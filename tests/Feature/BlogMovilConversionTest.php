<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Blog en celular (2026-11-30, docs/funcionalidades/blog-movil-conversion.md): reglas que no deben romperse. */
class BlogMovilConversionTest extends TestCase
{
    public function test_reglas_de_celular_en_el_post(): void
    {
        $v = file_get_contents(resource_path('views/blog/show.blade.php'));
        // iOS hace zoom con letra < 16px en los campos
        $this->assertStringContainsString('font-size: 16px !important', $v);
        // los formularios marcados para que la barra fija se esconda sobre ellos y el atajo/barra lleven ahí
        $this->assertStringContainsString('id="hdv-form" data-hdv-form="medio"', $v);
        $this->assertStringContainsString('data-hdv-form="final"', $v);
        // la barra va en TODO post y el flotante genérico se oculta en celular siempre
        $this->assertStringNotContainsString("@if(\$cluster)\n                @include('blog._cta-sticky-whatsapp'", $v);
        $this->assertStringContainsString("@section('hideWhatsappFloatMobile', '1')", $v);
        $this->assertStringContainsString("hdvTrack('blog_scroll'", $v);

        $bar = file_get_contents(resource_path('views/blog/_cta-sticky-whatsapp.blade.php'));
        $this->assertStringContainsString('visibles === 0', $bar);   // se esconde con un formulario en pantalla
    }

    public function test_formularios_sin_casilla_de_aviso_y_con_teclado_correcto(): void
    {
        foreach (['livewire/blog/cta-capture', 'livewire/blog/succession-calculator', 'livewire/forms/blog-quick-valuation-form'] as $f) {
            $v = file_get_contents(resource_path("views/{$f}.blade.php"));
            $this->assertStringNotContainsString('wire:model="aviso"', $v, $f);
            $this->assertStringContainsString('Al enviar aceptas', $v, $f);
            $this->assertStringContainsString('inputmode="tel"', $v, $f);
        }
        $this->assertStringContainsString('inputmode="numeric" wire:model="valorInmueble"',
            file_get_contents(resource_path('views/livewire/blog/succession-calculator.blade.php')));
    }
}
