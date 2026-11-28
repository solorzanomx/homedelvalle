<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Support\ClienteResumen;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Ficha del cliente "en qué va y qué sigue" (2026-11-28). docs/funcionalidades/ficha-cliente-resumen.md
 * Protege:
 *  - interest_types SIEMPRE lista (un texto suelto "compra" tumbaba la ficha con 500);
 *  - datos en español (nada de "apartment" / "$0 – $X");
 *  - último contacto = humano (no automatizaciones ni fallidos);
 *  - la ficha no anida <style> (descartaba .cli-layout y salía en una columna).
 */
class FichaClienteResumenTest extends TestCase
{
    public function test_interest_types_siempre_es_lista(): void
    {
        $this->assertSame(['compra'], Client::normalizarIntereses('"compra"'));
        $this->assertSame(['compra'], Client::normalizarIntereses('compra'));
        $this->assertSame(['venta', 'compra'], Client::normalizarIntereses('["venta","compra"]'));
        $this->assertSame(['venta', 'compra'], Client::normalizarIntereses('venta, compra'));
        $this->assertSame(['venta'], Client::normalizarIntereses(['venta', 'venta', '']));
        $this->assertNull(Client::normalizarIntereses(null));
        $this->assertNull(Client::normalizarIntereses(''));
        $this->assertNull(Client::normalizarIntereses([]));

        $c = new Client();
        $c->interest_types = 'compra';
        $this->assertSame(['compra'], $c->interest_types);
        $this->assertSame('["compra"]', $c->getAttributes()['interest_types']);
    }

    public function test_datos_en_espanol(): void
    {
        $this->assertSame('Departamento', ClienteResumen::tipoInmueble('apartment'));
        $this->assertSame('Casa', ClienteResumen::tipoInmueble('casa'));
        $this->assertSame('Hasta $5,000,000', ClienteResumen::presupuesto(null, 5000000));
        $this->assertSame('Desde $3,000,000', ClienteResumen::presupuesto(3000000, 0));
        $this->assertSame('$3,000,000 – $5,000,000', ClienteResumen::presupuesto(3000000, 5000000));
        $this->assertNull(ClienteResumen::presupuesto(0, null));

        $c = new Client(['interest_types' => ['venta', 'renta_inquilino']]);
        $this->assertSame('Vende · Busca rentar', ClienteResumen::queEs($c));
        $sin = new Client();
        $this->assertSame('Propietario', ClienteResumen::queEs($sin, collect([['rol' => 'Propietario'], ['rol' => 'Propietario']])));
        $this->assertSame('Sin definir', ClienteResumen::queEs($sin, collect()));
    }

    public function test_ultimo_contacto_ignora_automatizaciones_y_fallidos(): void
    {
        Carbon::setTestNow('2026-11-28 12:00');
        $interacciones = collect([(object) ['type' => 'call', 'created_at' => Carbon::parse('2026-11-16 10:00')]]);
        $correos = collect([(object) ['status' => 'failed', 'created_at' => Carbon::parse('2026-11-27 10:00')]]);
        $mensajes = collect([
            (object) ['user_id' => null, 'status' => 'sent', 'channel' => 'email', 'created_at' => Carbon::parse('2026-11-28 09:00')],   // automatización
            (object) ['user_id' => 3, 'status' => 'skipped', 'channel' => 'whatsapp', 'created_at' => Carbon::parse('2026-11-28 09:00')],
        ]);

        $u = ClienteResumen::ultimoContacto($interacciones, $correos, $mensajes);
        $this->assertSame('Llamada', $u['canal']);
        $this->assertSame(12, $u['dias']);
        $this->assertSame('atento', $u['nivel']);
        $this->assertNull(ClienteResumen::ultimoContacto(collect(), collect(), collect()));
        Carbon::setTestNow();
    }

    public function test_proxima_accion_es_lo_mas_cercano(): void
    {
        $tareas = collect([['titulo' => 'Llamar', 'fecha' => Carbon::parse('2026-12-05'), 'vencida' => false]]);
        $visitas = collect([['fecha' => Carbon::parse('2026-12-01 11:00'), 'inmueble' => 'Calle Ficticia 1', 'confirmada' => true]]);
        $this->assertSame('Visita', ClienteResumen::proxima($tareas, $visitas)['tipo']);

        $sinFecha = collect([['titulo' => 'Mandar ficha', 'fecha' => null, 'vencida' => false]]);
        $this->assertSame('Visita', ClienteResumen::proxima($sinFecha, $visitas)['tipo']);
        $this->assertSame('Mandar ficha', ClienteResumen::proxima($sinFecha, collect())['texto']);
        $this->assertNull(ClienteResumen::proxima(collect(), collect()));
    }

    public function test_ficha_no_anida_style(): void
    {
        foreach (['show' => '.cli-layout', 'index' => '.view-toggle', 'edit' => '.section-title'] as $vista => $primeraRegla) {
            $v = file_get_contents(resource_path("views/clients/{$vista}.blade.php"));
            $ini = strpos($v, "@section('styles')");
            $seccion = substr($v, $ini, strpos($v, '@endsection', $ini) - $ini);
            $this->assertStringNotContainsString('<style', $seccion, $vista);
            $this->assertStringContainsString($primeraRegla, $seccion, $vista);
        }

        // "correos@if(...)" no es directiva para Blade (parece correo) y deja un @endif suelto → 500.
        foreach (['show', 'index', 'edit', '_resumen', '_tratos_pendientes'] as $vista) {
            $src = file_get_contents(resource_path("views/clients/{$vista}.blade.php"));
            $this->assertDoesNotMatchRegularExpression('/\\w@(if|foreach|endif)\\b/', $src, $vista);
        }
    }

    public function test_documentos_que_faltan_segun_lo_que_es(): void
    {
        $vende = new Client(['interest_types' => ['venta'], 'marital_status' => 'casado']);
        $docs = collect([
            (object) ['category' => 'ine_frente', 'status' => 'verified', 'captacion_status' => 'pendiente'],
            (object) ['category' => 'curp', 'status' => 'pending', 'captacion_status' => 'pendiente'],
            (object) ['category' => 'comprobante_domicilio', 'status' => 'rejected', 'captacion_status' => 'pendiente'],
            (object) ['category' => 'escritura', 'status' => 'pending', 'captacion_status' => 'aprobado'],
        ]);
        $r = ClienteResumen::documentos($vende, $docs, collect());
        $estado = collect($r['persona'])->pluck('estado', 'label');
        $this->assertSame('ok', $estado['Identificación oficial']);
        $this->assertSame('revision', $estado['CURP']);
        $this->assertSame('rechazado', $estado['Comprobante de domicilio']);
        $this->assertSame('falta', $estado['Acta de Matrimonio']);            // casado → la pide
        $this->assertSame('ok', collect($r['inmueble'])->pluck('estado', 'label')['Escritura']);

        // Inquilino: solo identidad (lo de la renta vive en su trato), nada del inmueble.
        $inq = ClienteResumen::documentos(new Client(['interest_types' => ['renta_inquilino']]), collect(), collect());
        $this->assertSame([], $inq['inmueble']);
        $this->assertNotContains('Constancia de situación fiscal', collect($inq['persona'])->pluck('label'));

        // Sin interés definido ni inmuebles: no inventa requisitos.
        $this->assertSame([], ClienteResumen::documentos(new Client(), collect(), collect()));
    }

    public function test_actividad_trae_grupo_para_filtrar(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/ClientController.php'));
        // Cada push al timeline lleva 'grupo' (los filtros de la vista dependen de él).
        $this->assertSame(substr_count($src, "'type_label'"), substr_count($src, "'grupo'"));
        $this->assertStringContainsString("\$msg->user_id ? 'contacto' : 'automatico'", $src);
    }

    public function test_editar_permite_corregir_lo_que_captura_el_alta(): void
    {
        // Urgencia, ingresos y financiamiento solo se podían capturar en el alta (Fase 4).
        $src = file_get_contents(app_path('Http/Controllers/ClientController.php'));
        $update = substr($src, strpos($src, 'public function update(Request'));
        $update = substr($update, 0, strpos($update, '$request->validate([') + 4000);
        foreach (['search_urgency', 'income_type', 'income_amount', 'financing_type', 'financing_preauth_amount', 'nss', 'infonavit_balance'] as $campo) {
            $this->assertStringContainsString("'{$campo}'", $update, $campo);
        }
        $vista = file_get_contents(resource_path('views/clients/edit.blade.php'));
        foreach (['search_urgency', 'income_type', 'financing_type', 'id="legales"'] as $campo) {
            $this->assertStringContainsString($campo, $vista, $campo);
        }
    }
}
