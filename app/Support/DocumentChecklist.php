<?php

namespace App\Support;

use App\Models\Document;
use Illuminate\Support\Collection;

/**
 * Arma la vista de documentos de un trato a partir de "secciones" (qué
 * categorías aplican): por sección, las categorías con archivos, las que
 * faltan, y "otros" (subidos fuera de lista — nada se oculta jamás).
 * Lo usan RentalDocumentChecklist (rentas) y OperationDocumentChecklist (ventas).
 */
class DocumentChecklist
{
    /** Sección con las etiquetas oficiales de Document::CATEGORIES. */
    public static function section(string $key, string $title, string $icon, array $categoryKeys, string $client = 'any'): array
    {
        $labels = Document::CATEGORIES;
        $cats = [];
        foreach ($categoryKeys as $k) {
            $cats[$k] = $labels[$k] ?? $k;
        }

        return compact('key', 'title', 'icon', 'client') + ['categories' => $cats];
    }

    /**
     * @param  Collection<int, Document>  $docs
     * @param  callable(Document, array): bool  $belongs  ¿el documento pertenece a esta sección (por persona)?
     */
    public static function assemble(Collection $docs, array $sections, callable $belongs): array
    {
        $docs = $docs->sortByDesc('created_at')->values();
        $shown = [];
        $out = [];

        foreach ($sections as $section) {
            $present = [];
            $missing = [];
            foreach ($section['categories'] as $key => $label) {
                $catDocs = $docs->filter(fn($d) => $d->category === $key && $belongs($d, $section))
                    ->reject(fn($d) => isset($shown[$d->id]))->values();
                foreach ($catDocs as $d) {
                    $shown[$d->id] = true;
                }
                $catDocs->isEmpty() ? $missing[$key] = $label : $present[] = ['key' => $key, 'label' => $label, 'docs' => $catDocs];
            }
            $out[] = $section + ['present' => $present, 'missing' => self::sinAlternativasDeIdentificacion($missing, $present)];
        }

        return ['sections' => $out, 'others' => $docs->reject(fn($d) => isset($shown[$d->id]))->values()];
    }

    /** Formas de identificarse: con UNA basta (INE en un archivo, INE frente + vuelta, pasaporte o identificación oficial). */
    public const IDENTIFICACION = ['identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte'];

    /**
     * «Sin subir» no pide otra identificación si ya tiene una (2026-12-20, caso real: INE frente y vuelta en un archivo y el
     * trato seguía pidiendo INE frente, INE reverso, pasaporte e identificación oficial). Con solo un lado de la INE, pide
     * solo el otro lado. Un documento rechazado no cuenta.
     */
    public static function sinAlternativasDeIdentificacion(array $missing, array $present): array
    {
        $tiene = collect($present)->filter(fn ($p) => in_array($p['key'], self::IDENTIFICACION, true)
            && collect($p['docs'])->contains(fn ($d) => ($d->status ?? null) !== 'rejected'))->pluck('key')->all();
        $completa = array_intersect($tiene, ['ine_ambas', 'pasaporte', 'identificacion']) !== []
            || (in_array('ine_frente', $tiene, true) && in_array('ine_reverso', $tiene, true));
        if ($completa) {
            return array_diff_key($missing, array_flip(self::IDENTIFICACION));
        }
        if (in_array('ine_frente', $tiene, true) || in_array('ine_reverso', $tiene, true)) {
            $falta = in_array('ine_frente', $tiene, true) ? 'ine_reverso' : 'ine_frente';

            return array_diff_key($missing, array_flip(array_diff(self::IDENTIFICACION, [$falta])));
        }
        // Sin ninguna: una sola forma de pedirla (la lectura detecta si el archivo trae frente y vuelta) o pasaporte
        if (isset($missing['ine_ambas'])) {
            $missing = array_diff_key($missing, array_flip(['ine_frente', 'ine_reverso', 'identificacion']));
        }

        return $missing;
    }
}
