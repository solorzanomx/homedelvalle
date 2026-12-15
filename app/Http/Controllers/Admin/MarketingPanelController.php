<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\MarketingPanel;
use Illuminate\Http\Request;

/** Menú Marketing reorganizado (2026-12-15): panel «Cartera y nutrición» y la página de herramientas anteriores. */
class MarketingPanelController extends Controller
{
    public const PERIODOS = ['30' => 'Últimos 30 días', '90' => 'Últimos 3 meses', '365' => 'Último año'];

    public function cartera(Request $request)
    {
        $periodo = array_key_exists((string) $request->input('periodo'), self::PERIODOS) ? (string) $request->input('periodo') : '30';
        $desde = now()->subDays((int) $periodo)->startOfDay();

        return view('admin.marketing.cartera', [
            'periodo' => $periodo, 'periodos' => self::PERIODOS,
            'cartera' => MarketingPanel::cartera($desde),
            'nutricion' => MarketingPanel::nutricion($desde),
            'material' => MarketingPanel::material(),
            'interesados' => MarketingPanel::interesados($desde),
            'whatsapp' => MarketingPanel::whatsappSinRegistrar($desde),
            'modoPrueba' => \App\Support\ModoPrueba::activo(),
        ]);
    }

    public function anteriores()
    {
        return view('admin.marketing.anteriores', [
            'titulo' => 'Herramientas anteriores de Marketing',
            'sub' => 'Salieron del menú en la revisión del 15 de diciembre de 2026 porque mostraban datos equivocados, se llenaban a mano y nadie las llenaba, o las reemplazó algo que funciona solo. No se borró nada: siguen aquí por si las necesitas.',
            'items' => [
                ['admin.attribution', 'Atribución de origen', 'Conversiones por página de entrada y fuente. Útil como detalle; el resumen por canal está en el Embudo.'],
                ['admin.analytics', 'Analytics', 'Sus números salían de tablas viejas (propiedades «activas» y «deals») y salían en cero. Lo de hoy está en Mi día y en el Embudo.'],
                ['admin.marketing.campaigns', 'Campañas', 'Se llenaban a mano. Las cartas se miden solas en Prospección (📈 embudo por carta) y las redes en Redes.'],
                ['admin.marketing.channels', 'Canales', 'Contaba solo clientes con canal puesto a mano. El Embudo por canal lo calcula solo.'],
                ['admin.segments.index', 'Segmentos', 'Agrupaba clientes, no leads, y no alimentaba nada en uso. La bandeja de Leads ya agrupa por lo que toca.'],
                ['admin.scoring.index', 'Lead Scoring', 'Los puntos nunca bajan y sumaban por correos automáticos. Los leads usan caliente / tibio / frío.'],
                ['admin.newsletters.subscribers', 'Suscriptores', 'Nada en el sitio inscribe gente aquí. Lo reemplazó Cartera con permiso.'],
                ['admin.newsletters.campaigns', 'Newsletter', 'Solo tuvo un envío de prueba. Lo reemplazó la nutrición (un artículo de su tema cada 30 días).'],
                ['admin.submissions.index', 'Leads histórico', 'Copia vieja de los formularios de contacto; todos ya crean el lead en Leads.'],
            ],
        ]);
    }

    /** Revisión de Contenido (2026-12-15): lo que salió del menú Blog / Redes / Sitio web, sin borrar nada. */
    public function contenidoAnteriores()
    {
        return view('admin.marketing.anteriores', [
            'titulo' => 'Herramientas anteriores de Contenido',
            'sub' => 'Salieron del menú en la revisión del 15 de diciembre de 2026: no se usaban, quedaron vacías o las reemplazó otra pantalla. No se borró nada.',
            'items' => [
                ['admin.carousels.index', 'Carruseles IG', 'Cinco carruseles de abril sin publicar. Los carruseles de hoy salen del plan del mes en Redes.'],
                ['admin.social.stories.index', 'Historias', 'Un borrador vacío. No se usa.'],
                ['admin.social.calendar', 'Calendario Social', 'Junta blog y redes en un mes. El blog tiene su Calendario y Redes su plan del mes.'],
                ['admin.carousels.prompts', 'Plantillas IA', 'Indicaciones en inglés para DALL·E que solo usaban los Carruseles IG; fuera del estilo de la marca.'],
                ['admin.carousels.image-test', 'Test imágenes IA', 'Pantalla de prueba de los Carruseles IG.'],
                ['admin.forms.index', 'Formularios', 'Constructor de formularios: no hay ninguno. Los formularios del sitio están hechos a la medida.'],
                ['admin.pages.index', 'Páginas', 'Páginas /p/… vacías que repetían las del sitio; ahora redirigen a la real o dan 404.'],
                ['admin.menus.index', 'Menús', 'Sin elementos: el menú del sitio está fijo en el código.'],
                ['admin.media.index', 'Medios', 'Biblioteca con 7 archivos. Las imágenes del blog y de las propiedades se suben en su propia pantalla.'],
            ],
        ]);
    }
}
