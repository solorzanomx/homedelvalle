<?php

namespace Tests\Feature;

use App\Http\Controllers\PropertyPhotoController;
use App\Models\Property;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Bug real 2026-11-26: subir fotos de celular a una propiedad marcaba "Error al subir fotos"
 * sin motivo. El límite por foto era 5 MB (una foto normal de celular pesa 8-15 MB) y el JS
 * no leía los errores de validación de Laravel. Ahora el navegador las reduce antes de subir
 * y el servidor acepta hasta 15 MB como red de seguridad.
 */
class PropertyPhotoUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('status')->default('available');
            $t->string('photo')->nullable();
            $t->timestamps();
        });
        Schema::create('property_photos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('property_id');
            $t->string('path');
            $t->string('description')->nullable();
            $t->string('espacio')->nullable(); $t->json('calidad')->nullable(); $t->string('hash')->nullable(); $t->timestamp('analizada_at')->nullable();   // galería 2026-12-03
            $t->boolean('is_primary')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });
    }

    private function upload(Property $property, array $files)
    {
        $request = Request::create('/properties/' . $property->id . '/photos', 'POST', [], [], ['photos' => $files]);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $this->app->instance('request', $request);

        return app(PropertyPhotoController::class)->store($request, $property);
    }

    public function test_acepta_foto_de_celular_de_8_mb(): void
    {
        $property = Property::withoutEvents(fn () => Property::forceCreate(['title' => 'Oficinas 70 m2']));

        $response = $this->upload($property, [UploadedFile::fake()->image('IMG_0001.jpg', 1600, 1200)->size(8000)]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, $property->photos()->count());
    }

    public function test_heic_se_rechaza_con_mensaje_claro(): void
    {
        $property = Property::withoutEvents(fn () => Property::forceCreate(['title' => 'Oficinas 70 m2']));

        try {
            $this->upload($property, [UploadedFile::fake()->create('IMG_0002.heic', 3000, 'image/heic')]);
            $this->fail('Debió rechazar el HEIC');
        } catch (ValidationException $e) {
            $msg = implode(' ', \Illuminate\Support\Arr::flatten($e->errors()));
            $this->assertStringContainsString('JPG', $msg);
        }
    }
}
