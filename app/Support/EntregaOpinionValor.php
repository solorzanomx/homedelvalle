<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\Interaction;
use App\Models\Property;
use App\Models\PropertyValuation;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Ligar una Opinión de Valor a su cliente e inmueble y entregarla (2026-12-15, docs/funcionalidades/opinion-valor-entrega.md).
 *
 * Antes la valuación solo quedaba ligada si nacía desde un inmueble con dueño; creada «suelta» no había cómo ligarla
 * ni mandarla. Y el PDF nunca se guardaba: el documento del cliente apuntaba a un archivo que no existía.
 *
 * El cliente se liga A TRAVÉS del inmueble (valuations.property_id → properties.client_id), igual que siempre:
 * así la ve el Portal del vendedor (CaminoVendedor) y aparece en la ficha del cliente y del inmueble.
 */
class EntregaOpinionValor
{
    public const TIPOS = ['apartment' => 'Apartment', 'house' => 'House', 'condo_house' => 'CondoHouse', 'land' => 'Land', 'office' => 'Office'];

    public static function folio(PropertyValuation $v): string
    {
        return 'OV-' . str_pad((string) $v->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Liga la valuación a un inmueble del cliente, o crea el inmueble (borrador) con los datos de la valuación.
     * Nunca le quita el inmueble a otro dueño.
     */
    public static function ligar(PropertyValuation $v, Client $client, ?Property $property, ?User $user): Property
    {
        if ($property) {
            if ($property->client_id && $property->client_id !== $client->id) {
                throw new \RuntimeException('Ese inmueble ya tiene otro dueño registrado (' . ($property->owner?->name ?? '—') . ').');
            }
            if (! $property->client_id) {
                $property->update(['client_id' => $client->id]);
            }
        } else {
            $property = self::crearInmueble($v, $client, $user);
        }

        $v->update(['property_id' => $property->id]);
        // Si ya se había generado el PDF, el documento pasa a la ficha del cliente
        Document::where('valuation_id', $v->id)->where('category', 'opinion_valor')->update(['client_id' => $client->id, 'property_id' => $property->id]);

        Interaction::create([
            'client_id' => $client->id, 'property_id' => $property->id, 'valuation_id' => $v->id, 'user_id' => $user?->id,
            'type' => 'valuation',
            'description' => 'La Opinión de Valor ' . self::folio($v) . ' quedó ligada a ' . ($property->address ?: $property->title) . '.',
        ]);

        return $property;
    }

    /** Inmueble nuevo en borrador con lo que ya se capturó en la valuación (capturar una vez). */
    private static function crearInmueble(PropertyValuation $v, Client $client, ?User $user): Property
    {
        $tipo = self::TIPOS[$v->input_type] ?? 'Apartment';
        $colonia = $v->colonia?->name ?? $v->input_colonia_raw;

        return Property::create([
            'title' => (Property::PROPERTY_TYPES[$tipo] ?? 'Inmueble') . ($colonia ? ' en ' . $colonia : ''),
            'price' => (float) ($v->suggested_list_price ?? 0),
            'status' => 'inactive',
            'operation_type' => 'sale',
            'property_type' => $tipo,
            'client_id' => $client->id,
            'assigned_user_id' => $client->assigned_user_id ?? $user?->id,
            'address' => $v->input_address,
            'colony' => $colonia,
            'market_colonia_id' => $v->input_colonia_id,
            'city' => 'Benito Juárez',
            'bedrooms' => $v->input_bedrooms,
            'bathrooms' => $v->input_bathrooms,
            'half_bathrooms' => $v->input_half_bathrooms,
            'parking' => $v->input_parking,
            'area' => $v->input_m2_total,
            'construction_area' => $v->input_m2_const,
        ]);
    }

    /** Genera el PDF y lo GUARDA (disco privado) + documento del cliente con el archivo real. Devuelve la ruta. */
    public static function guardarPdf(PropertyValuation $v, ?User $user = null): string
    {
        $bytes = OpinionValorPdf::generar($v);
        $slug = \Illuminate\Support\Str::slug($v->colonia?->name ?? $v->input_colonia_raw ?? 'inmueble');
        $nombre = 'Opinion-de-Valor-' . $slug . '-' . self::folio($v) . '.pdf';
        $ruta = 'valuations/' . $nombre;
        SecureFiles::put($ruta, $bytes);
        $v->update(['pdf_path' => $ruta]);

        $property = $v->property;
        Document::updateOrCreate(
            ['valuation_id' => $v->id, 'category' => 'opinion_valor'],
            [
                'client_id' => $property?->client_id, 'property_id' => $property?->id, 'uploaded_by' => $user?->id ?? auth()->id(),
                'label' => 'Opinión de Valor ' . self::folio($v), 'file_path' => $ruta, 'file_name' => $nombre,
                'mime_type' => 'application/pdf', 'file_size' => strlen($bytes), 'status' => 'verified',
            ]
        );

        return $ruta;
    }

    /** Liga pública firmada (60 días) para descargar el PDF desde WhatsApp. Firma relativa + dominio público. */
    public static function liga(PropertyValuation $v): string
    {
        return LigasCortas::para(\App\Services\InteresadosService::urlPublica(
            URL::temporarySignedRoute('opinion-valor.descargar', now()->addDays(60), ['valuation' => $v->id], false)));   // corta (2026-12-17)
    }

    /**
     * Artículo que acompaña la entrega (2026-12-16): Alejandro: «comúnmente traen precios en la cabeza muy altos contra la
     * valuación… me gustaría siempre entregar la opinión de valor e invitarlos a leer un tema de blog». Es material de
     * apoyo (liga personal firmada: «Abrió el artículo…» en su ficha). Solo se ofrece si ya está publicado.
     */
    public const ARTICULO = 'por-que-tu-opinion-de-valor-sale-mas-baja-que-los-anuncios';

    public static function articulo(): ?\App\Models\Post
    {
        return \App\Models\Post::published()->where('slug', self::ARTICULO)->where('material_apoyo', true)->first();
    }

    /** @param ?Post $articulo  si viene, el mensaje lo invita a leerlo; con $conLiga además pega su liga personal. */
    public static function mensaje(PropertyValuation $v, Client $client, ?User $user, bool $conLiga, ?\App\Models\Post $articulo = null): string
    {
        $donde = $v->property?->address ?: ($v->input_address ?: 'tu inmueble');
        $texto = EstiloMensajes::inicio($client->name, $user?->name)
            . "\n\nTe comparto la opinión de valor de {$donde}: ahí vienen el precio que te recomendamos para salir al mercado, el rango en que normalmente cerraría y con qué inmuebles lo comparamos.";
        if ($conLiga) {
            $texto .= "\n\n" . self::liga($v);
        }
        if ($articulo) {
            // Encuadre acordado: le pasa a todos, no «estás equivocado»
            $texto .= "\n\nTe dejo también una lectura corta que nos ayuda a todos los dueños: por qué los anuncios de la colonia casi siempre se ven más caros que una opinión de valor."
                . ($conLiga ? "\n" . MaterialApoyo::url($articulo, $client) : '');
        }

        return $texto . "\n\nCuando la revises, platicamos la estrategia; si te surge cualquier duda, aquí estoy.";
    }

    /** Entregada = el cliente ya la tiene (también la ve en su Portal: CaminoVendedor acepta final/delivered). */
    public static function registrarEnvio(PropertyValuation $v, Client $client, ?User $user, string $canal): void
    {
        $v->update(['status' => 'delivered', 'delivered_at' => $v->delivered_at ?? now()]);
        Interaction::create([
            'client_id' => $client->id, 'property_id' => $v->property_id, 'valuation_id' => $v->id, 'user_id' => $user?->id,
            'type' => 'valuation',
            'description' => '📄 Le enviaste la Opinión de Valor ' . self::folio($v) . ' por ' . $canal . '.',
        ]);
    }

    /** El cliente abrió la liga (una vez por día, para no llenar el historial). */
    public static function registrarApertura(PropertyValuation $v): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        $client = $v->property?->owner;
        if (! $client) {
            return;
        }
        $ya = Interaction::where('valuation_id', $v->id)->where('description', 'like', '👀 Abrió su Opinión de Valor%')->whereDate('created_at', today())->exists();
        if (! $ya) {
            // interactions.user_id es NOT NULL: el asesor del inmueble o quien hizo la valuación
            Interaction::create(['client_id' => $client->id, 'property_id' => $v->property_id, 'valuation_id' => $v->id, 'type' => 'valuation',
                'user_id' => $v->property?->assigned_user_id ?? $v->created_by ?? $client->assigned_user_id,
                'description' => '👀 Abrió su Opinión de Valor ' . self::folio($v) . '.']);
        }
    }
}
