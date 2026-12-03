<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Support\FotoInmueble;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Galería de fotos de la propiedad (2026-12-03, docs/funcionalidades/galeria-fotos.md): una sola galería para alta y
 * edición, la primera foto es la portada, girar/enderezar, borrar varias con deshacer, IA para espacio y texto
 * alternativo, orden sugerido y subida desde el celular con liga firmada.
 */
class PropertyPhotoController extends Controller
{
    public const REGLAS = [
        'photos' => 'required|array|max:' . PropertyPhoto::MAX,
        // El navegador las reduce antes de subir (y convierte HEIC); este límite es la red de seguridad
        'photos.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:15360',
    ];

    public const MENSAJES = [
        'photos.*.image' => 'Uno de los archivos no es una imagen válida.',
        'photos.*.mimes' => 'Formato no soportado: usa JPG, PNG o WEBP.',
        'photos.*.max' => 'Una foto pesa más de 15 MB.',
        'photos.*.uploaded' => 'Una foto no se pudo recibir (probablemente pesa demasiado para el servidor).',
    ];

    public function store(Request $request, Property $property)
    {
        $request->validate(self::REGLAS, self::MENSAJES);
        $r = self::guardar($property, $request->file('photos'));
        if ($r === null) {
            return $request->ajax()
                ? response()->json(['error' => 'Máximo ' . PropertyPhoto::MAX . ' fotos.'], 422)
                : back()->with('error', 'La propiedad ya tiene el máximo de ' . PropertyPhoto::MAX . ' fotos.');
        }
        if ($request->ajax()) {
            return response()->json(['success' => true, 'photos' => $r, 'total' => $property->photos()->count()]);
        }

        return back()->with('success', count($r) . ' foto(s) subida(s).');
    }

    /** Guarda archivos (CRM o celular). La primera foto de la propiedad es la portada. null si ya está llena. */
    public static function guardar(Property $property, array $files): ?array
    {
        $maxNew = PropertyPhoto::MAX - $property->photos()->count();
        if ($maxNew <= 0) {
            return null;
        }
        $order = $property->photos()->max('sort_order') ?? 0;
        $hayPortada = $property->photos()->exists();
        $out = [];
        foreach (array_slice($files, 0, $maxNew) as $file) {
            $result = (new \App\Services\ImageOptimizer())->process($file, 'properties/photos');
            $path = $result['lg'] ?? $result['original'];
            $foto = $property->photos()->create(['path' => $path, 'is_primary' => ! $hayPortada, 'sort_order' => ++$order]);
            if (! $hayPortada) {
                $hayPortada = true;
                $property->update(['photo' => $path]);
            }
            FotoInmueble::medir($foto);
            $out[] = FotoInmueble::datos($foto->fresh());
        }

        return $out;
    }

    /** JSON de la galería (fotos, avisos, qué falta). Lo usa la galería al abrir y mientras suben desde el celular. */
    public function lista(Property $property)
    {
        return response()->json(FotoInmueble::lista($property));
    }

    public function setPrimary(Request $request, Property $property, PropertyPhoto $photo)
    {
        // La portada es la primera: se mueve al inicio
        abort_unless($photo->property_id === $property->id, 404);
        $ids = $property->photos()->orderBy('sort_order')->pluck('id')->reject(fn ($id) => $id === $photo->id)->prepend($photo->id)->all();
        self::ordenar($property, $ids);

        return $request->ajax() ? response()->json(['success' => true]) : back()->with('success', 'Imagen principal actualizada.');
    }

    public function update(Request $request, Property $property, PropertyPhoto $photo)
    {
        abort_unless($photo->property_id === $property->id, 404);
        $validated = $request->validate([
            'description' => 'nullable|string|max:255',
            'espacio' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(PropertyPhoto::ESPACIOS))],
        ]);
        $photo->update($validated);

        return $request->ajax() ? response()->json(['success' => true, 'photo' => FotoInmueble::datos($photo->fresh())]) : back()->with('success', 'Descripción actualizada.');
    }

    public function reorder(Request $request, Property $property)
    {
        $request->validate(['order' => 'required|array', 'order.*' => 'integer|exists:property_photos,id']);
        self::ordenar($property, $request->input('order'));

        return $request->ajax() ? response()->json(['success' => true]) : back()->with('success', 'Orden actualizado.');
    }

    /** Guarda el orden; la primera queda como portada (antes la portada era una estrella aparte y el sitio la adelantaba). */
    public static function ordenar(Property $property, array $ids): void
    {
        foreach (array_values($ids) as $pos => $id) {
            PropertyPhoto::where('id', $id)->where('property_id', $property->id)->update(['sort_order' => $pos + 1, 'is_primary' => $pos === 0]);
        }
        $primera = $property->photos()->orderBy('sort_order')->first();
        if ($primera) {
            $property->photos()->where('id', '!=', $primera->id)->update(['is_primary' => false]);
            $primera->update(['is_primary' => true]);
            $property->update(['photo' => $primera->path]);
        }
    }

    public function destroy(Request $request, Property $property, PropertyPhoto $photo)
    {
        abort_unless($photo->property_id === $property->id, 404);
        self::borrar($property, [$photo->id]);

        return $request->ajax() ? response()->json(['success' => true, 'total' => $property->photos()->count()]) : back()->with('success', 'Foto eliminada.');
    }

    /** Borrar varias (la galería espera unos segundos para permitir "Deshacer" y luego llama aquí). */
    public function borrarVarias(Request $request, Property $property)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        self::borrar($property, $request->input('ids'));

        return response()->json(['success' => true, 'total' => $property->photos()->count()]);
    }

    private static function borrar(Property $property, array $ids): void
    {
        foreach ($property->photos()->whereIn('id', $ids)->get() as $f) {
            Storage::disk('public')->delete($f->path);
            $f->delete();
        }
        self::ordenar($property, $property->photos()->orderBy('sort_order')->pluck('id')->all());
        if (! $property->photos()->exists()) {
            $property->update(['photo' => null]);
        }
    }

    public function girar(Request $request, Property $property, PropertyPhoto $photo)
    {
        abort_unless($photo->property_id === $property->id, 404);
        $g = (float) $request->validate(['grados' => 'required|numeric|between:-180,180'])['grados'];
        abort_unless(in_array($g, [90.0, -90.0, 180.0, -180.0], true) || abs($g) <= 15, 422);
        $ok = FotoInmueble::girar($photo, $g);

        return response()->json(['success' => $ok, 'photo' => FotoInmueble::datos($photo->fresh())], $ok ? 200 : 422);
    }

    /** IA (Haiku 5.5): espacio y texto alternativo. La galería la llama después de subir, de a una. */
    public function analizar(Request $request, Property $property, PropertyPhoto $photo)
    {
        abort_unless($photo->property_id === $property->id, 404);
        if (! $photo->analizada_at || $request->boolean('otra_vez')) {
            FotoInmueble::analizarIA($photo);
        }

        return response()->json(['success' => true, 'photo' => FotoInmueble::datos($photo->fresh(), FotoInmueble::repetidas($property)), 'faltan' => FotoInmueble::faltan($property)]);
    }

    public function sugerir(Property $property)
    {
        return response()->json(['order' => FotoInmueble::ordenSugerido($property), 'faltan' => FotoInmueble::faltan($property)]);
    }

    // ── Subir desde el celular (liga firmada, sin iniciar sesión) ─────────────────────────────────────────────

    public const HORAS_LIGA = 48;

    public function ligaCelular(Property $property)
    {
        // Firma relativa + dominio público: es una ruta pública y SeparateAdminHost la manda del subdominio admin al
        // dominio público (una firma absoluta se rompería al cambiar de host).
        $url = rtrim(config('app.url'), '/') . URL::temporarySignedRoute('fotos-celular', now()->addHours(self::HORAS_LIGA), ['property' => $property->id], absolute: false);
        $qr = 'data:image/png;base64,' . base64_encode((new PngWriter())->write(new QrCode(data: $url, size: 280, margin: 8))->getString());

        return response()->json(['url' => $url, 'qr' => $qr, 'horas' => self::HORAS_LIGA]);
    }

    public function celular(Request $request, Property $property)
    {
        return view('properties.fotos-celular', [
            'property' => $property, 'subirUrl' => $request->fullUrl(),
            'total' => $property->photos()->count(),
        ]);
    }

    public function celularSubir(Request $request, Property $property)
    {
        $request->validate(self::REGLAS, self::MENSAJES);
        $r = self::guardar($property, $request->file('photos'));
        if ($r === null) {
            return response()->json(['error' => 'Esta propiedad ya tiene ' . PropertyPhoto::MAX . ' fotos.'], 422);
        }

        return response()->json(['success' => true, 'subidas' => count($r), 'total' => $property->photos()->count()]);
    }
}
