<?php

namespace App\Support;

use App\Models\RentalProcess;

/**
 * El siguiente paso del PROPIETARIO que renta su inmueble (2026-12-03, docs/funcionalidades/portal-clientes.md).
 * Antes su inicio solo decía "1 proceso de renta · 0 documentos". Sale de la etapa del trato y de la decisión
 * pendiente sobre el candidato (TenantInvestigation visible para el dueño).
 *
 * @return array{eyebrow: string, titulo: string, texto: string, cta: ?string, url: ?string}
 */
class PasoArrendador
{
    public static function para(RentalProcess $r): array
    {
        $ver = route('portal.rentals.show', $r->id);
        $inv = $r->investigation;
        if ($inv?->visible_to_owner && $inv->owner_decision === 'pending') {
            return ['eyebrow' => 'Tu decisión', 'titulo' => 'Revisa al candidato para tu inmueble', 'texto' => 'Ya está su investigación: ingresos, referencias y garantía. Dinos si avanzamos con él.', 'cta' => 'Revisar candidato', 'url' => route('portal.rentals.investigacion', $r->id)];
        }

        return match ($r->stage) {
            'captacion' => ['eyebrow' => 'En proceso', 'titulo' => 'Preparamos tu inmueble para rentarlo', 'texto' => 'Revisamos el precio de renta, las condiciones y tu Acuerdo de Representación.', 'cta' => 'Ver mi renta', 'url' => $ver],
            'verificacion' => ['eyebrow' => 'En proceso', 'titulo' => 'Revisamos tus documentos', 'texto' => 'Con tu escritura e identificación aprobadas, publicamos tu inmueble.', 'cta' => 'Ver mis documentos', 'url' => $ver],
            'publicacion', 'busqueda' => ['eyebrow' => 'En el mercado', 'titulo' => 'Buscamos al inquilino ideal', 'texto' => 'Tu inmueble está publicado. Filtramos a los interesados antes de agendar visitas.', 'cta' => 'Ver mi renta', 'url' => $ver],
            'investigacion' => ['eyebrow' => 'Candidato en revisión', 'titulo' => 'Investigamos al candidato', 'texto' => 'Revisamos sus ingresos, referencias y garantía. Te pedimos tu decisión en cuanto esté lista.', 'cta' => 'Ver mi renta', 'url' => $ver],
            'contrato' => ['eyebrow' => 'Casi listo', 'titulo' => 'Preparamos el contrato', 'texto' => 'Te avisamos para la firma. Revisa que tus datos y los del inmueble estén correctos.', 'cta' => 'Ver mi renta', 'url' => $ver],
            'entrega' => ['eyebrow' => 'Último paso', 'titulo' => 'Entrega del inmueble', 'texto' => 'Coordinamos la entrega con inventario fotográfico; te avisamos fecha y hora.', 'cta' => 'Ver mi renta', 'url' => $ver],
            'activo', 'renovacion' => ['eyebrow' => 'Renta activa', 'titulo' => 'Tu inmueble está rentado', 'texto' => 'Aquí tienes el contrato, el inventario y los datos de tu renta.', 'cta' => 'Ver mi renta', 'url' => $ver],
            default => ['eyebrow' => 'Tu renta', 'titulo' => $r->stage_label ?? 'En proceso', 'texto' => 'Tu asesor te mantiene al tanto de cada avance.', 'cta' => 'Ver mi renta', 'url' => $ver],
        };
    }
}
