<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactoHistorico;
use App\Support\ContactosEnCrm;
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
        $q = ContactoHistorico::query()
            ->when($tipo, fn ($w) => $w->where('tipo', $tipo))
            ->when($request->boolean('recientes'), fn ($w) => $w->where('alta_en', '>=', '2025-01-01'))
            ->when($request->query('estado') === 'pendientes', fn ($w) => $w->whereNull('revisado_at'))
            ->when($request->query('estado') === 'revisados', fn ($w) => $w->whereNotNull('revisado_at'))
            ->when($request->query('crm') === 'si', fn ($w) => $w->where('esta_en_crm', true))
            ->when($request->query('crm') === 'no', fn ($w) => $w->where('esta_en_crm', false))
            ->when(trim((string) $request->query('q')) !== '', function ($w) use ($request) {
                $s = trim((string) $request->query('q'));
                $tel = ContactoHistorico::tel10($s);
                $w->where(fn ($x) => $x->where('nombre', 'like', "%{$s}%")->orWhere('empresa', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")->orWhere('notas', 'like', "%{$s}%")
                    ->when($tel, fn ($y) => $y->orWhere('telefono', $tel)));
            });

        $filas = $q->orderByDesc('alta_en')->paginate(50)->withQueryString();
        $cruce = new ContactosEnCrm;   // en vivo para la página: si alguien ya lo dio de alta, se ve al momento
        $enCrm = $filas->getCollection()->mapWithKeys(fn ($c) => [$c->id => $cruce->de($c)]);

        return view('admin.contactos-historicos.index', [
            'filas' => $filas,
            'enCrm' => $enCrm,
            'yaEnCrm' => ContactoHistorico::where('esta_en_crm', true)->count(),
            'conteo' => ContactoHistorico::selectRaw('tipo, count(*) n, sum(case when esta_en_crm then 1 else 0 end) en_crm, sum(case when revisado_at is null then 0 else 1 end) revisados, sum(case when alta_en >= ? then 1 else 0 end) recientes', ['2025-01-01'])
                ->groupBy('tipo')->get()->keyBy('tipo'),
            'total' => ContactoHistorico::count(),
            'tipo' => $tipo,
        ]);
    }

    public function importar(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:20480|mimes:xls,xlsx,csv,txt']);
        // Se lee del temporal de la subida y no se guarda: trae datos personales de miles de personas.
        $res = ImportarContactosEasyBroker::importar(ImportarContactosEasyBroker::leer($request->file('archivo')->getRealPath()));
        $ya = (new ContactosEnCrm)->cruzarTodos();

        return redirect()->route('admin.contactos-historicos.index')->with('success',
            "Listo: {$res['leidos']} filas → {$res['contactos']} contactos ({$res['nuevos']} nuevos, {$res['actualizados']} ya estaban); {$ya} ya están en el CRM. Nadie recibió ningún mensaje.");
    }

    public function cruzar()
    {
        $ya = (new ContactosEnCrm)->cruzarTodos();

        return back()->with('success', "Listo: {$ya} de estos contactos ya están en el CRM.");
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
