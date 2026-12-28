<?php

namespace App\Http\Controllers;

use App\Models\Acceso;
use App\Models\User;
use App\Support\Seguridad\Accesos;
use App\Support\Seguridad\DosPasos;
use App\Support\Seguridad\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Verificación en dos pasos (cada quien la suya) y accesos del equipo (solo admins). docs/funcionalidades/seguridad-accesos.md */
class SeguridadController extends Controller
{
    public function dosPasos(Request $request)
    {
        $u = $request->user();
        $secreto = null;
        if (! DosPasos::activa($u)) {
            $secreto = $request->session()->get('dos_pasos_nuevo') ?: Totp::nuevoSecreto();
            $request->session()->put('dos_pasos_nuevo', $secreto);
        }

        return view('seguridad.dos-pasos', [
            'u' => $u,
            'activa' => DosPasos::activa($u),
            'obligatoria' => DosPasos::obligatoria($u),
            'secreto' => $secreto,
            'qr' => $secreto ? Totp::qrSvg(Totp::uri($u->email, $secreto)) : null,
            'respaldos' => session('respaldos'),
            'porCorreo' => DosPasos::porCorreo($u),
            'metodo' => $request->query('metodo'),
            'codigoEnviado' => $request->session()->has('dos_pasos_correo'),
            'restantes' => DosPasos::respaldosRestantes($u),
        ]);
    }

    public function confirmar(Request $request)
    {
        $request->validate(['codigo' => 'required|string|max:10']);
        $u = $request->user();
        $secreto = $request->session()->get('dos_pasos_nuevo');
        $paso = $secreto ? Totp::verificar($secreto, (string) $request->input('codigo')) : null;
        if (! $paso) {
            return redirect()->route('seguridad.dos-pasos', ['metodo' => 'app'])->with('error', 'El código no coincide. Escribe el que muestra tu app ahora (cambia cada 30 segundos) y revisa que el celular tenga la hora automática.');
        }
        $codigos = DosPasos::activar($u, $secreto, $paso);
        $request->session()->forget('dos_pasos_nuevo');
        DosPasos::recordarDispositivo($u);

        return redirect()->route('seguridad.dos-pasos')->with('respaldos', $codigos)->with('success', 'Listo: tu cuenta ya pide el código del celular.');
    }

    /** Método sencillo: un código al correo para confirmar que le llega, y queda activa. */
    public function correoEnviar(Request $request)
    {
        $request->session()->put('dos_pasos_correo', DosPasos::mandarCodigoCorreo($request->user()));

        return redirect()->route('seguridad.dos-pasos', ['metodo' => 'correo'])->with('success', 'Te mandamos un código a tu correo.');
    }

    public function correoConfirmar(Request $request)
    {
        $request->validate(['codigo' => 'required|string|max:10']);
        if (! DosPasos::codigoCorreoValido($request->session()->get('dos_pasos_correo'), (string) $request->input('codigo'))) {
            return redirect()->route('seguridad.dos-pasos', ['metodo' => 'correo'])->with('error', 'El código no coincide o venció. Pide uno nuevo.');
        }
        $u = $request->user();
        DosPasos::activarCorreo($u);
        $request->session()->forget(['dos_pasos_correo', 'dos_pasos_nuevo']);
        DosPasos::recordarDispositivo($u->fresh());

        return redirect()->route('seguridad.dos-pasos')->with('success', 'Listo: al entrar desde otro dispositivo te mandaremos un código a tu correo.');
    }

    public function nuevosRespaldos(Request $request)
    {
        $u = $request->user();
        abort_unless(DosPasos::activa($u), 404);
        if (! Hash::check((string) $request->input('password'), $u->password)) {
            return back()->with('error', 'La contraseña no es correcta.');
        }

        return back()->with('respaldos', DosPasos::nuevosRespaldos($u))->with('success', 'Nuevos códigos de respaldo: los anteriores ya no sirven.');
    }

    public function quitar(Request $request)
    {
        $u = $request->user();
        if (DosPasos::obligatoria($u)) {
            return back()->with('error', 'Para administradores es obligatoria. Si cambiaste de celular, usa «Cambiar de celular».');
        }
        if (! Hash::check((string) $request->input('password'), $u->password)) {
            return back()->with('error', 'La contraseña no es correcta.');
        }
        DosPasos::quitar($u);

        return back()->with('success', 'Se quitó la verificación en dos pasos.');
    }

    /** Cambiar de celular: con la contraseña y un código vigente se reinicia y se vuelve a escanear. */
    public function cambiarCelular(Request $request)
    {
        $u = $request->user();
        $okCodigo = DosPasos::porCorreo($u) || DosPasos::comprobar($u, (string) $request->input('codigo'));
        if (! Hash::check((string) $request->input('password'), $u->password) || ! $okCodigo) {
            return back()->with('error', 'La contraseña o el código no son correctos.');
        }
        DosPasos::quitar($u);
        $request->session()->forget('dos_pasos_nuevo');

        return redirect()->route('seguridad.dos-pasos')->with('success', 'Elige de nuevo cómo quieres recibir el código.');
    }

    // ── Solo admins ──

    public function accesos(Request $request)
    {
        $q = Acceso::with('user:id,name,last_name,email')->latest('created_at');
        if ($request->query('ver') === 'fallidos') {
            $q->where('resultado', '!=', 'ok');
        }

        return view('seguridad.accesos', [
            'accesos' => $q->limit(200)->get(),
            'equipo' => User::where('role', '!=', 'client')->orderByDesc('is_active')->orderBy('name')->get(),
            'fallidos24' => Acceso::where('resultado', '!=', 'ok')->where('created_at', '>=', now()->subDay())->count(),
            'nuevos7' => Acceso::where('dispositivo_nuevo', true)->where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function quitarA(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Usa tu propia pantalla de verificación.');
        abort_if($user->role === 'client', 404);
        DosPasos::quitar($user);   // la alerta la manda Accesos::vigilarUsuario (User::saved)

        return back()->with('success', 'Listo. La próxima vez que ' . $user->name . ' entre configurará su celular nuevo.');
    }
}
