<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Operation;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dueños de un inmueble y compradores adicionales de una venta (2026-12-14, PartesOperacion,
 * docs/funcionalidades/duenos-y-compradores-multiples.md). Se elige un cliente existente o se da de alta con nombre,
 * correo y teléfono (si ya existe alguien con ese correo o teléfono, se reutiliza: nunca se duplica).
 */
class PartesOperacionController extends Controller
{
    private function persona(Request $r, string $interes): Client
    {
        $d = $r->validate([
            'client_id' => 'nullable|exists:clients,id',
            'nombre' => 'required_without:client_id|nullable|string|max:150',
            'email' => 'nullable|email|max:190',
            'telefono' => 'nullable|string|max:25',
        ]);
        if (! empty($d['client_id'])) {
            return Client::findOrFail($d['client_id']);
        }
        $tel = \App\Support\LeadResumen::tel10($d['telefono'] ?? null);
        $existe = Client::query()
            ->when(! empty($d['email']), fn ($q) => $q->orWhere('email', $d['email']))
            ->when($tel, fn ($q) => $q->orWhere('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel))
            ->when(empty($d['email']) && ! $tel, fn ($q) => $q->whereRaw('1 = 0'))
            ->first();

        return $existe ?? Client::create(['name' => trim($d['nombre']), 'email' => $d['email'] ?? null, 'phone' => $tel ?? ($d['telefono'] ?? null),
            'interest_types' => [$interes], 'client_type' => $interes === 'venta' ? 'owner' : 'buyer', 'assigned_user_id' => $r->user()->id]);
    }

    public function agregarDueno(Request $request, Property $property)
    {
        $c = $this->persona($request, 'venta');
        $extra = $request->validate(['vive_extranjero' => 'nullable|boolean', 'porcentaje' => 'nullable|numeric|min:0|max:100']);
        DB::table('property_owners')->updateOrInsert(['property_id' => $property->id, 'client_id' => $c->id],
            ['vive_extranjero' => $request->boolean('vive_extranjero'), 'porcentaje' => $extra['porcentaje'] ?? null, 'updated_at' => now(), 'created_at' => now()]);
        if ($request->boolean('vive_extranjero') && ! $property->vendedor_extranjero) {
            $property->update(['vendedor_extranjero' => true]);   // cuenta mexicana para Infonavit (RequisitosCompradores)
        }

        return back()->with('success', "Dueño agregado: {$c->name}. Su expediente aparece en el trato de venta.");
    }

    /** ¿Quién firma? Cada dueño (por defecto) o el representante con poder. */
    public function quienFirma(Request $request, Property $property)
    {
        $property->update(['firma_representante' => $request->input('firma') === 'representante']);

        return back()->with('success', $property->firma_representante
            ? 'Listo: firma el representante con poder; en su expediente se pide el poder notarial.'
            : 'Listo: la promesa y el reconocimiento de comisión van solo a nombre de los dueños, con la firma de cada uno.');
    }

    public function quitarDueno(Property $property, Client $client)
    {
        DB::table('property_owners')->where('property_id', $property->id)->where('client_id', $client->id)->delete();

        return back()->with('success', "{$client->name} ya no aparece como dueño (su ficha de cliente se conserva).");
    }

    public function agregarComprador(Request $request, Operation $operation)
    {
        abort_unless(in_array($operation->type, ['venta', 'captacion'], true), 422);
        $c = $this->persona($request, 'compra');
        DB::table('operation_buyers')->updateOrInsert(['operation_id' => $operation->id, 'client_id' => $c->id], ['updated_at' => now(), 'created_at' => now()]);

        return back()->with('success', "Comprador agregado: {$c->name}. Firma la promesa y el reconocimiento de comisión, y tiene su expediente.");
    }

    public function quitarComprador(Operation $operation, Client $client)
    {
        DB::table('operation_buyers')->where('operation_id', $operation->id)->where('client_id', $client->id)->delete();

        return back()->with('success', "{$client->name} ya no aparece como comprador de este trato.");
    }
}
