<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\LegalDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Protección legal del sitio y del Portal (2026-12-07, docs/funcionalidades/proteccion-legal.md). Datos ficticios. */
class ProteccionLegalTest extends TestCase
{
    public function test_cada_formulario_publico_con_leyenda_de_privacidad_lleva_el_aviso_corto(): void
    {
        $faltan = [];
        foreach (array_merge(glob(resource_path('views/livewire/forms/*.blade.php')), glob(resource_path('views/livewire/blog/*.blade.php')),
            [resource_path('views/livewire/property-inquiry-form.blade.php'), resource_path('views/components/public/contact-form.blade.php'), resource_path('views/public/landing.blade.php')]) as $f) {
            $s = file_get_contents($f);
            if (preg_match('/(Acepto|aceptas|acepto) (el|la) <a [^>]*(aviso-de-privacidad|privacyDoc)/', $s) && ! str_contains($s, 'x-public.aviso-corto')) {
                $faltan[] = basename($f);
            }
        }
        $this->assertSame([], $faltan);
        $c = file_get_contents(resource_path('views/components/public/aviso-corto.blade.php'));
        $this->assertStringContainsString('Responsable:', $c);
        $this->assertStringContainsString('para negarte', $c);
        // 2026-12-09: sin casilla (consentimiento tácito con leyenda junto al botón) y sin «política de privacidad»
        foreach (array_merge(glob(resource_path('views/livewire/forms/*.blade.php')), glob(resource_path('views/livewire/blog/*.blade.php')),
            [resource_path('views/livewire/property-inquiry-form.blade.php'), resource_path('views/components/public/contact-form.blade.php'), resource_path('views/public/landing.blade.php')]) as $f) {
            $s = file_get_contents($f);
            $this->assertDoesNotMatchRegularExpression('/type="checkbox"[^>]*(wire:model(\.live)?="(aviso|accept_privacy)"|name="accept_privacy")/', $s, basename($f));
            $this->assertStringNotContainsStringIgnoringCase('política de privacidad', $s, basename($f));
        }
    }

    public function test_acuerdo_de_confidencialidad_solo_a_propietarios(): void
    {
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('email')->nullable(); $t->timestamps(); });
        Schema::create('clients', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->unsignedBigInteger('user_id')->nullable(); $t->text('interest_types')->nullable(); $t->timestamps(); });
        Schema::create('properties', function (Blueprint $t) { $t->id(); $t->string('title')->nullable(); $t->unsignedBigInteger('client_id')->nullable(); $t->timestamps(); });
        Model::withoutEvents(function () {
            Client::create(['name' => 'Compradora', 'email' => 'compra@test.local', 'interest_types' => ['compra']]);
            Client::create(['name' => 'Vendedor', 'email' => 'vende@test.local', 'interest_types' => ['venta']]);
            $d = Client::create(['name' => 'Dueño sin interés', 'email' => 'dueno@test.local', 'interest_types' => []]);
            \App\Models\Property::withoutEvents(fn () => \App\Models\Property::create(['title' => 'Casa', 'client_id' => $d->id]));
        });
        $this->assertFalse(LegalDocument::esPropietario('compra@test.local'));
        $this->assertTrue(LegalDocument::esPropietario('VENDE@test.local'));
        $this->assertTrue(LegalDocument::esPropietario('dueno@test.local'));
        $this->assertContains('contrato-confidencialidad', config('portal.legal_documents_owner_only'));
    }

    public function test_documento_legal_se_puede_despublicar(): void
    {
        $c = file_get_contents(app_path('Http/Controllers/Admin/LegalController.php'));
        $this->assertStringContainsString("'is_public' => \$request->boolean('is_public'),", $c);
        $this->assertStringContainsString("'status' => \$validated['status'] ?? \$document->status", $c);
    }
}
