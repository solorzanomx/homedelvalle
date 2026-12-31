<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactoHistorico;
use App\Services\EmailService;
use App\Support\ContactosEnCrm;
use App\Support\FelicitacionHistoricos;
use App\Support\ModoPrueba;
use App\Support\RevisarCorreos;
use App\Support\ImportarContactosEasyBroker;
use Illuminate\Http\Request;

/** 🗂 Contactos históricos (EasyBroker): listas por tipo, importar y marcar lo revisado. Solo admins. */
class ContactoHistoricoController extends Controller
{
    public const PASAR_A = ['constructora' => 'Lo pasé a Constructoras', 'broker' => 'Lo pasé a Brokers externos', 'proveedor' => 'Lo pasé a Proveedores',
        'cliente' => 'Lo pasé a Clientes', 'lead' => 'Lo pasé a Leads', 'no' => 'Revisado: se queda aquí'];

    public function index(Request $request)
    {
        $tipo = array_key_exists($request->query('tipo'), ContactoHistorico::TIPOS) ? $request->query('tipo') : null;
        $aperturas = FelicitacionHistoricos::aperturas();
        $q = ContactoHistorico::query()
            ->when($tipo, fn ($w) => $w->where('tipo', $tipo))
            ->when($request->boolean('recientes'), fn ($w) => $w->where('alta_en', '>=', '2025-01-01'))
            ->when($request->query('estado') === 'pendientes', fn ($w) => $w->whereNull('revisado_at'))
            ->when($request->query('estado') === 'revisados', fn ($w) => $w->whereNotNull('revisado_at'))
            ->when(array_key_exists((string) $request->query('correo'), RevisarCorreos::ESTADOS), fn ($w) => $w->where('email_estado', $request->query('correo')))
            ->when(in_array($request->query('feli'), ['enviado', 'abrio', 'clic', 'no_abrio'], true), function ($w) use ($request, $aperturas) {
                $f = $request->query('feli');
                $w->whereNotNull('felicitado_at');
                $abrio = array_keys($aperturas);
                $clic = array_keys(array_filter($aperturas, fn ($a) => $a['clic']));
                match ($f) {
                    'abrio' => $w->whereIn('email', $abrio ?: ['-']),
                    'clic' => $w->whereIn('email', $clic ?: ['-']),
                    'no_abrio' => $w->whereNotIn('email', $abrio ?: ['-']),
                    default => null,
                };
            })
            ->when(($dom = self::dominio($request->query('dominio'))) !== null, fn ($w) => $w->where(fn ($x) => $x->where('email', 'like', '%@' . $dom)->orWhere('email', 'like', '%.' . $dom)))
            ->when($request->query('crm') === 'si', fn ($w) => $w->where('esta_en_crm', true))
            ->when($request->query('crm') === 'no', fn ($w) => $w->where('esta_en_crm', false))
            ->when(trim((string) $request->query('q')) !== '', function ($w) use ($request) {
                $s = trim((string) $request->query('q'));
                $tel = ContactoHistorico::tel10($s);
                $w->where(fn ($x) => $x->where('nombre', 'like', "%{$s}%")->orWhere('empresa', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")->orWhere('notas', 'like', "%{$s}%")
                    ->when($tel, fn ($y) => $y->orWhere('telefono', $tel)));
            });

        $porPagina = in_array((int) $request->query('por'), [50, 100, 200], true) ? (int) $request->query('por') : 50;
        $filas = $q->orderByDesc('alta_en')->paginate($porPagina)->withQueryString();
        $cruce = new ContactosEnCrm;   // en vivo para la página: si alguien ya lo dio de alta, se ve al momento
        $enCrm = $filas->getCollection()->mapWithKeys(fn ($c) => [$c->id => $cruce->de($c)]);

        return view('admin.contactos-historicos.index', [
            'filas' => $filas,
            'enCrm' => $enCrm,
            'yaEnCrm' => ContactoHistorico::where('esta_en_crm', true)->count(),
            'correos' => ContactoHistorico::selectRaw('email_estado, count(*) n')->groupBy('email_estado')->pluck('n', 'email_estado'),
            'feli' => FelicitacionHistoricos::resumen(),
            'borrables' => FelicitacionHistoricos::borrables()->count(),
            'rebotados' => FelicitacionHistoricos::rebotados()->count(),
            'rebotadosConTel' => FelicitacionHistoricos::rebotados()->whereNotNull('telefono')->whereIn('tipo', ['constructor', 'propietario'])->count(),
            'modoPrueba' => ModoPrueba::activo(),
            'conteo' => ContactoHistorico::selectRaw('tipo, count(*) n, sum(case when esta_en_crm then 1 else 0 end) en_crm, sum(case when revisado_at is null then 0 else 1 end) revisados, sum(case when alta_en >= ? then 1 else 0 end) recientes', ['2025-01-01'])
                ->groupBy('tipo')->get()->keyBy('tipo'),
            'total' => ContactoHistorico::count(),
            'tipo' => $tipo,
            'aperturas' => $aperturas,
            // Dominios (que no son Gmail/Hotmail…) con más rebotes: suelen ser empresas que cerraron
            'dominiosRebote' => ContactoHistorico::whereIn('id', FelicitacionHistoricos::rebotados()->select('id'))->pluck('email')
                ->map(fn ($e) => substr(strrchr((string) $e, '@') ?: '', 1))->filter(fn ($d) => $d && ! in_array($d, RevisarCorreos::CONOCIDOS, true))
                ->countBy()->sortDesc()->take(8),
        ]);
    }

    public function importar(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:20480|mimes:xls,xlsx,csv,txt']);
        // Se lee del temporal de la subida y no se guarda: trae datos personales de miles de personas.
        $res = ImportarContactosEasyBroker::importar(ImportarContactosEasyBroker::leer($request->file('archivo')->getRealPath()));
        $ya = (new ContactosEnCrm)->cruzarTodos();
        (new RevisarCorreos)->todos();

        return redirect()->route('admin.contactos-historicos.index')->with('success',
            "Listo: {$res['leidos']} filas → {$res['contactos']} contactos ({$res['nuevos']} nuevos, {$res['actualizados']} ya estaban); {$ya} ya están en el CRM. Nadie recibió ningún mensaje.");
    }

    public function cruzar()
    {
        $ya = (new ContactosEnCrm)->cruzarTodos();

        return back()->with('success', "Listo: {$ya} de estos contactos ya están en el CRM.");
    }

    /** «notaria134.com», «@notaria134.com» o «correo@notaria134.com» → «notaria134.com». */
    public static function dominio(?string $d): ?string
    {
        $d = mb_strtolower(trim((string) $d));
        $d = ltrim(str_contains($d, '@') ? substr(strrchr($d, '@'), 1) : $d, '.');

        return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $d) ? $d : null;
    }

    /** Borrar los contactos elegidos con las casillas (2026-12-31). Quien está en el CRM se queda; la marca de rebote/baja también. */
    public function borrarSeleccion(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer']);
        $cruce = new ContactosEnCrm;
        $borrar = [];
        $salvados = 0;
        foreach (ContactoHistorico::whereIn('id', $data['ids'])->get() as $c) {
            if ($m = $cruce->de($c)) {
                $c->forceFill(['en_crm' => $m, 'esta_en_crm' => true])->saveQuietly();
                $salvados++;
            } else {
                $borrar[] = $c->id;
            }
        }
        ContactoHistorico::whereIn('id', $borrar)->delete();

        return back()->with('success', 'Borré ' . count($borrar) . ' ' . (count($borrar) === 1 ? 'contacto' : 'contactos') . '.'
            . ($salvados ? " {$salvados} se quedaron porque ya están en el CRM." : ''));
    }

    public function revisarCorreos()
    {
        $n = (new RevisarCorreos)->todos();
        $malos = array_sum(array_intersect_key($n, array_flip(['dominio', 'desechable', 'invalido', 'rebote'])));

        return back()->with('success', 'Correos revisados (sin mandar nada): ' . ($n['ok'] ?? 0) . ' se ven bien, '
            . ($n['mal_escrito'] ?? 0) . " mal escritos con corrección sugerida, {$malos} no sirven.");
    }

    public function corregirCorreo(ContactoHistorico $contacto)
    {
        abort_unless($contacto->email_sugerido, 422);
        $contacto->forceFill(['email' => $contacto->email_sugerido, 'email_sugerido' => null])->save();
        [$estado, $sug] = (new RevisarCorreos)->revisar($contacto->email);
        $contacto->forceFill(['email_estado' => $estado, 'email_sugerido' => $sug, 'email_revisado_at' => now()])->saveQuietly();

        return back()->with('success', "Correo corregido a {$contacto->email}.");
    }

    public function felicitar(Request $request, EmailService $mail)
    {
        $data = $request->validate(['cuantos' => 'nullable|integer|min:1|max:' . FelicitacionHistoricos::MAX_TANDA, 'muestra' => 'nullable|boolean']);
        if ($request->boolean('muestra')) {
            $c = FelicitacionHistoricos::pendientes()->first() ?? ContactoHistorico::whereIn('tipo', FelicitacionHistoricos::TIPOS)->first();
            abort_unless($c, 404);
            $yo = $request->user();
            $ok = $mail->send($yo->email, '[Muestra] ' . FelicitacionHistoricos::ASUNTO, FelicitacionHistoricos::html($c), $yo->name);

            return back()->with($ok ? 'success' : 'error', $ok ? "Te mandé una muestra a {$yo->email} (con el texto de «{$c->tipo}»)." : 'No salió la muestra: revisa la configuración del correo.');
        }
        if (ModoPrueba::activo()) {
            return back()->with('error', 'El modo prueba está prendido: a los contactos no les llegaría. Actívalo en Correo → Configuración y vuelve aquí.');
        }
        $n = FelicitacionHistoricos::tanda((int) ($data['cuantos'] ?? 50), $mail);

        return back()->with('success', "Tanda enviada: {$n['enviado']} correos" . ($n['fallo'] ? ", {$n['fallo']} fallaron" : '')
            . ($n['ya_en_crm'] ? ", {$n['ya_en_crm']} se saltaron porque ya están en el CRM" : '') . '. Mañana revisa cuántos rebotaron antes de mandar la siguiente.');
    }

    public function borrarViejos(Request $request)
    {
        $esperado = FelicitacionHistoricos::borrables()->count();
        $request->validate(['confirmar' => 'required|in:' . $esperado], ['confirmar.in' => "Escribe {$esperado} para confirmar."]);
        [$borrados, $salvados] = FelicitacionHistoricos::borrarViejos();

        return back()->with('success', "Borré {$borrados} inquilinos, compradores y sin etiqueta viejos." . ($salvados ? " {$salvados} se quedaron porque ya están en el CRM." : ''));
    }

    public function borrarRebotados(Request $request)
    {
        $esperado = FelicitacionHistoricos::rebotados()->count();
        $request->validate(['confirmar' => 'required|in:' . $esperado], ['confirmar.in' => "Escribe {$esperado} para confirmar."]);
        [$borrados, $salvados] = FelicitacionHistoricos::borrarRebotados();

        return back()->with('success', "Borré {$borrados} contactos cuyo correo rebotó." . ($salvados ? " {$salvados} se quedaron porque ya están en el CRM." : '')
            . ' Su correo sigue marcado como inválido: no se le volverá a escribir.');
    }

    public function revisar(Request $request, ContactoHistorico $contacto)
    {
        $data = $request->validate(['pasado_a' => 'nullable|in:' . implode(',', array_keys(self::PASAR_A))]);
        $contacto->update($data['pasado_a'] ?? null
            ? ['pasado_a' => $data['pasado_a'], 'revisado_at' => now()]
            : ['pasado_a' => null, 'revisado_at' => null]);

        return back()->with('success', 'Anotado.');
    }
}
