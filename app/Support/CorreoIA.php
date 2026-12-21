<?php

namespace App\Support;

use App\Models\Captacion;
use App\Models\Client;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\PropertyValuation;
use App\Models\User;
use App\Services\AI\AIManager;
use Illuminate\Support\Str;

/**
 * «✨ Redactar con IA» en la pestaña ✉️ Correo de la ficha del cliente (2026-12-20, docs/funcionalidades/correo-desde-la-ficha.md).
 * Alejandro: «responder con sugerencia de la IA que lea todo lo que ha pasado y me ayude en contexto a redactar el correo, y
 * que de ahí pueda enviar la presentación».
 *  - Lee el caso completo: el correo que contesta (y los anteriores), notas iniciales y notas internas, la captación y su etapa,
 *    la opinión de valor (precio autorizado, si la abrió), llamadas/visitas y lo que ya se le mandó.
 *  - Contesta punto por punto lo que pregunta; si se adjunta la Presentación u Opinión de valor, lo dice en el texto.
 *  - Solo redacta: nunca envía. Agente `clientes.correo` (Sonnet 5.5, Configuración → IA).
 */
class CorreoIA
{
    public const AGENTE = 'clientes.correo';

    /** @return array{asunto: string, cuerpo: string}|null */
    public static function sugerir(Client $c, User $asesor, ?Message $respondeA = null, ?string $indicaciones = null, array $adjuntos = [], ?string $ajuste = null, ?string $borrador = null): ?array
    {
        $prompt = self::contexto($c, $asesor, $respondeA, $adjuntos)
            . ($indicaciones ? "\n\nLO QUE EL ASESOR QUIERE DECIRLE (respétalo y úsalo): " . trim($indicaciones) : '')
            . ($borrador && $ajuste ? "\n\nBORRADOR ACTUAL:\n" . $borrador . "\n\nAJUSTE PEDIDO: " . $ajuste : '')
            . "\n\n" . self::instrucciones($c, $asesor, $respondeA, $adjuntos);

        $raw = rescue(fn () => app(AIManager::class)->agent(self::AGENTE, $prompt, null, ['_service' => self::AGENTE, 'max_tokens' => 4000]), null, true);
        if (! $raw) {
            return null;
        }
        $json = json_decode(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)), true);
        if (! is_array($json) || empty($json['cuerpo'])) {
            return null;
        }
        $cuerpo = trim((string) $json['cuerpo']);
        if ($p = EstiloMensajes::prohibida($cuerpo)) {   // una corrección si se coló una frase prohibida
            $raw2 = rescue(fn () => app(AIManager::class)->agent(self::AGENTE, $prompt . "\n\nCORRIGE: tu versión usó «{$p}», que está prohibido. Reescribe sin esa frase.", null, ['_service' => self::AGENTE, 'max_tokens' => 4000]), null, true);
            $j2 = $raw2 ? json_decode(preg_replace('/^```(?:json)?|```$/m', '', trim($raw2)), true) : null;
            if (is_array($j2) && ! empty($j2['cuerpo'])) {
                $json = $j2;
                $cuerpo = trim((string) $j2['cuerpo']);
            }
        }

        return ['asunto' => trim((string) ($json['asunto'] ?? ($respondeA ? CorreoCliente::asuntoRespuesta($respondeA) : 'Home del Valle'))), 'cuerpo' => $cuerpo];
    }

    /** Todo lo que pasó con este cliente, en texto para la IA. */
    public static function contexto(Client $c, User $asesor, ?Message $respondeA, array $adjuntos): string
    {
        $t = "CLIENTE: {$c->name}" . ($c->email ? " · {$c->email}" : '') . ($c->phone ? " · tel. {$c->phone}" : '') . "\n";
        $t .= 'Qué es: ' . (ClienteResumen::queEs($c) ?? 'sin definir') . "\n";
        if ($c->initial_notes) {
            $t .= "Notas iniciales: " . Str::limit(trim($c->initial_notes), 1200) . "\n";
        }

        $cap = Captacion::with('property')->where('client_id', $c->id)->latest()->first();
        if ($cap) {
            $t .= "\nCAPTACIÓN (buscamos su exclusiva / Acuerdo de Representación): " . ($cap->property_address ?: $cap->property?->title ?? '')
                . ' · etapa: ' . ($cap->portal_etapa ?? $cap->status) . ($cap->precio_acordado ? ' · precio acordado $' . number_format((float) $cap->precio_acordado, 0) : '')
                . ($cap->motivo ? ' · motivo: ' . $cap->motivo : '') . ($cap->urgencia ? ' · urgencia: ' . $cap->urgencia : '') . "\n";
            if ($cap->notes_from_call) {
                $t .= 'Notas de la llamada: ' . Str::limit(trim($cap->notes_from_call), 800) . "\n";
            }
            $enviada = rescue(fn () => \App\Models\PresentationSend::where('captacion_id', $cap->id)->latest('sent_at')->first(), null, false);
            $t .= 'Presentación de Home del Valle: ' . ($enviada ? 'ya se la mandamos el ' . $enviada->sent_at?->format('d/m/Y') . ($enviada->pdf_viewed_at ? ' y la abrió' : '') : 'todavía no se la mandamos') . "\n";
        }

        $vals = rescue(fn () => PropertyValuation::whereIn('property_id', \App\Models\Property::where('client_id', $c->id)->pluck('id'))
            ->whereNull('archived_at')->latest()->take(3)->get(), collect(), false);
        foreach ($vals as $v) {
            $t .= 'OPINIÓN DE VALOR ' . EntregaOpinionValor::folio($v) . ': precio ' . ($v->final_price ? '$' . number_format($v->final_price, 0) : 'sin calcular')
                . ($v->price_override_authorized && $v->price_override ? ' (precio autorizado con él)' : '')
                . ($v->total_value_low ? ' · rango $' . number_format((float) $v->total_value_low, 0) . '–$' . number_format((float) $v->total_value_high, 0) : '')
                . ' · estado: ' . ($v->status === 'delivered' ? 'entregada' : $v->status) . "\n";
        }

        $hist = Interaction::where('client_id', $c->id)->latest()->take(25)->get()->reverse();
        if ($hist->isNotEmpty()) {
            $t .= "\nHISTORIAL (de lo más antiguo a lo más reciente; las notas son internas, NO se le citan):\n";
            foreach ($hist as $i) {
                $t .= '- ' . $i->created_at->format('d/m H:i') . ' [' . $i->type . '] ' . Str::limit(preg_replace('/\s+/u', ' ', CorreoTexto::decodificar($i->description)), 260) . "\n";
            }
        }

        $correos = Message::where('client_id', $c->id)->where('channel', 'email')->latest()->take(6)->get()->reverse();
        if ($correos->isNotEmpty()) {
            $t .= "\nCORREOS (de lo más antiguo a lo más reciente):\n";
            foreach ($correos as $m) {
                $t .= '--- ' . ($m->direction === 'inbound' ? 'ÉL ESCRIBIÓ' : 'LE ESCRIBIMOS') . ' el ' . $m->created_at->format('d/m H:i') . ' · «' . CorreoTexto::asunto($m->subject) . "»\n"
                    . Str::limit(CorreoTexto::paraLeer($m->body), $respondeA && $m->id === $respondeA->id ? 6000 : 900) . "\n";
            }
        }
        if ($respondeA) {
            $t .= "\nEL CORREO QUE VAMOS A CONTESTAR (contesta cada cosa que pregunta o pide):\n«" . CorreoTexto::asunto($respondeA->subject) . "»\n" . Str::limit(CorreoTexto::paraLeer($respondeA->body), 6000) . "\n";
        }
        if ($adjuntos) {
            $t .= "\nVA ADJUNTO EN ESTE CORREO: " . implode(' y ', array_map(fn ($a) => ['presentacion' => 'la Presentación de Home del Valle (equipo: Ana Laura Monsivais legal y fiscal, Alejandro Solórzano estrategia comercial; método, seguimiento con reportes y revisiones a los 15 y 30 días, home staging incluido, red de agentes como master broker, vigencia 90 días)', 'opinion' => 'su Opinión de Valor en PDF'][$a] ?? $a, $adjuntos)) . "\n";
        }

        return $t;
    }

    private static function instrucciones(Client $c, User $asesor, ?Message $respondeA, array $adjuntos): string
    {
        $pila = EstiloMensajes::pila($asesor->full_name ?: $asesor->name);

        return "TAREA: redacta el correo que {$pila}, de Home del Valle, le manda a " . EstiloMensajes::pila($c->name) . ($respondeA ? ' en respuesta a su correo' : '') . ".\n"
            . "REGLAS:\n"
            . "  - Escribe como {$pila}, en primera persona: si {$pila} es parte del equipo que mencionas (por ejemplo, quien llevaría la venta), di «yo» («yo llevaría tu venta y sería tu contacto»), nunca «{$pila} sería tu contacto».\n"
            . "  - De tú, cálido y profesional. Empieza con «" . EstiloMensajes::saludo($c->name) . "» (sin presentarte otra vez si ya se conocen). La firma la pone el sistema: NO firmes.\n"
            . ($respondeA ? "  - Contesta PUNTO POR PUNTO lo que pregunta o pide en su correo, en concreto y con lo que sabemos del caso; si algo lo responde mejor el adjunto, dilo en una línea («en la presentación te adjunto el detalle de…»). Si su correo se ve cortado, contesta lo que sí se lee.\n" : '')
            . ($adjuntos ? "  - Menciona que va adjunto (" . implode(' y ', array_map(fn ($a) => ['presentacion' => 'la presentación', 'opinion' => 'su opinión de valor'][$a] ?? $a, $adjuntos)) . ") y para qué le sirve.\n" : '')
            . "  - Usa el historial y las notas internas para entender el caso, pero NUNCA cites ni reveles notas internas (por ejemplo, que pensamos que su precio está alto). El precio se habla en llamada o visita, no en este correo, salvo que él lo pregunte.\n"
            . "  - Nunca prometas la venta ni un plazo de venta; sí lo que nosotros hacemos y cuándo. Si sigue con otra inmobiliaria con contrato vigente, respeta ese contrato: propón preparar todo ahora para arrancar el día que termine.\n"
            . "  - Términos: «opinión de valor» (nunca avalúo ni valuación formal), comisión 5 % (solo si la pregunta), Acuerdo de Representación.\n"
            . "  - Correo, no WhatsApp: párrafos cortos; si contestas varios puntos, puedes usar una lista breve con guiones. Sin emojis.\n"
            . EstiloMensajes::reglasIA() . "\n"
            . 'RESPONDE SOLO con JSON: {"asunto": "…", "cuerpo": "…"}' . ($respondeA ? ' (asunto: «' . CorreoCliente::asuntoRespuesta($respondeA) . '»)' : '') . '. En "cuerpo" usa saltos de línea \n entre párrafos.';
    }
}
