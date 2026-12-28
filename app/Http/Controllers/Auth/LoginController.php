<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Seguridad\Accesos;
use App\Support\Seguridad\DosPasos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Entrada al CRM. Desde 2026-12-28 primero se validan las credenciales SIN iniciar sesión; si la persona tiene
 * verificación en dos pasos (y este dispositivo no es de confianza) se pide el código antes de abrir la sesión.
 * Cada intento queda en `accesos` (docs/funcionalidades/seguridad-accesos.md).
 */
class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ], [
            'email.required' => 'El email es requerido',
            'email.email' => 'Ingresa un email valido',
            'password.required' => 'La contrasena es requerida',
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! Auth::validate($validated)) {
            Accesos::registrar($request, $user, $validated['email'], 'contrasena');

            return back()->withInput($request->only('email'))->with('error', 'Credenciales incorrectas');
        }
        if (! $user->is_active) {
            Accesos::registrar($request, $user, $validated['email'], 'inactivo');

            return back()->with('error', 'Tu cuenta esta desactivada. Contacta a tu asesor.');
        }

        if (DosPasos::esEquipo($user) && DosPasos::activa($user) && ! DosPasos::confiable($request, $user)) {
            $request->session()->put('dos_pasos', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'hasta' => now()->addMinutes(15)->timestamp, 'fallos' => 0,
                'correo' => DosPasos::porCorreo($user) ? DosPasos::mandarCodigoCorreo($user) : null]);

            return redirect()->route('login.dos-pasos');
        }

        return $this->entrar($request, $user, $request->boolean('remember'), 'ok');
    }

    public function dosPasos(Request $request)
    {
        if (! $this->pendiente($request)) {
            return redirect()->route('login')->with('error', 'Vuelve a escribir tu correo y contraseña.');
        }

        $u = User::find($this->pendiente($request)['id']);

        return view('auth.dos-pasos', ['porCorreo' => $u && DosPasos::porCorreo($u), 'correo' => $u ? self::correoOculto($u->email) : '']);
    }

    /** Volver a mandar el código por correo (si no llegó o ya venció). */
    public function reenviarCodigo(Request $request)
    {
        $p = $this->pendiente($request);
        $u = $p ? User::find($p['id']) : null;
        if (! $u || ! DosPasos::porCorreo($u)) {
            return redirect()->route('login');
        }
        $p['correo'] = DosPasos::mandarCodigoCorreo($u);
        $request->session()->put('dos_pasos', $p);

        return back()->with('info', 'Te mandamos un código nuevo. Revisa también la carpeta de spam.');
    }

    public static function correoOculto(string $email): string
    {
        [$nombre, $dominio] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($nombre, 0, 2) . str_repeat('•', max(1, mb_strlen($nombre) - 2)) . '@' . $dominio;
    }

    public function verificarDosPasos(Request $request)
    {
        $p = $this->pendiente($request);
        $user = $p ? User::find($p['id']) : null;
        if (! $user) {
            return redirect()->route('login')->with('error', 'Pasó demasiado tiempo. Vuelve a entrar.');
        }
        $request->validate(['codigo' => 'required|string|max:20']);

        $como = DosPasos::comprobar($user, (string) $request->input('codigo'), $p['correo'] ?? null);
        if (! $como) {
            Accesos::registrar($request, $user, $user->email, 'codigo');
            $p['fallos']++;
            if ($p['fallos'] >= 5) {
                $request->session()->forget('dos_pasos');

                return redirect()->route('login')->with('error', 'Demasiados códigos incorrectos. Vuelve a entrar.');
            }
            $request->session()->put('dos_pasos', $p);

            return back()->with('error', DosPasos::porCorreo($user)
                ? 'Código incorrecto o vencido. Copia el del correo más reciente, o pide uno nuevo.'
                : 'Código incorrecto. Revisa que sea el de «Home del Valle» en tu app y que no haya cambiado.');
        }

        $request->session()->forget('dos_pasos');
        if ($request->boolean('confiar')) {
            DosPasos::recordarDispositivo($user);
        }
        $r = $this->entrar($request, $user, (bool) $p['remember'], $como === 'respaldo' ? 'respaldo' : 'ok');
        if ($como === 'respaldo') {
            $quedan = DosPasos::respaldosRestantes($user);
            Accesos::alertar('Se usó un código de respaldo', ($user->full_name ?? $user->name) . ' entró con un código de respaldo. Le quedan ' . $quedan . '.', $user);
        }

        return $r;
    }

    private function pendiente(Request $request): ?array
    {
        $p = $request->session()->get('dos_pasos');

        return ($p && ($p['hasta'] ?? 0) > time()) ? $p : null;
    }

    private function entrar(Request $request, User $user, bool $remember, string $resultado)
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();
        Accesos::registrar($request, $user, $user->email, $resultado);

        if ($user->role === 'client') {
            return redirect()->route('portal.dashboard')->with('success', 'Bienvenido a tu portal!');
        }

        return redirect()->route('admin.dashboard')->with('success', 'Bienvenido de vuelta!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/')->with('success', 'Sesión cerrada exitosamente');
    }
}
