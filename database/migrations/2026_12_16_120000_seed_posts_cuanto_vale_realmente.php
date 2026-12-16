<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\BlogAutor;
use Illuminate\Database\Migrations\Migration;

/**
 * Sensibilizar el precio (2026-12-16, docs/funcionalidades/opinion-valor-entrega.md): Alejandro trajo un borrador
 * «¿Cuánto vale realmente mi casa?» para mandarlo con la opinión de valor a dueños que traen un precio muy alto.
 * Salen DOS borradores: el largo (SEO «cuánto vale mi casa», con referencias) y uno corto marcado material de apoyo,
 * que es el que viaja con la entrega de la Opinión de Valor (EntregaOpinionValor::ARTICULO). Correcciones al original:
 * sin nombres de portales, el método real (−6% oferta → cierre, PrecioMercado::NEGOCIACION) en vez de «ventas cerradas»
 * que nuestro PDF no muestra, citas verificadas (Bucchianeri y Minson dicho como es: salir alto suma casi nada), sin
 * pesos inventados en el ejemplo, prompts sin rostros. Nunca pisa un slug existente.
 */
return new class extends Migration
{
    private const POSTS = [
        'por-que-tu-opinion-de-valor-sale-mas-baja-que-los-anuncios' => [
            'file' => 'material/por-que-tu-opinion-de-valor-sale-mas-baja-que-los-anuncios.html',
            'material' => true,
            'title' => '¿Por qué tu opinión de valor sale más baja que los anuncios de tu colonia?',
            'meta_title' => '¿Por qué mi opinión de valor sale más baja que los anuncios?',
            'meta_description' => 'Los anuncios muestran lo que se pide, no lo que se paga. Por qué tu opinión de valor sale más baja y por qué a todos nos cuesta aceptarlo.',
            'excerpt' => 'Un anuncio no es una venta. Por qué tu opinión de valor sale más baja que los portales y por qué a todos los dueños nos cuesta verlo.',
            'focus' => 'opinión de valor más baja que los anuncios',
            'img' => ['A quiet residential street in Colonia del Valle, Mexico City, with classic apartment buildings, soft morning light, no people',
                'Hands only: a person holding a smartphone with a blurred generic real estate listings page next to a printed valuation report, no faces, no readable text',
                'A pencil checklist on a notepad next to a set of house keys on a wooden table, top view, no people, no readable text'],
        ],
        'cuanto-vale-realmente-mi-casa-precio-mercado' => [
            'file' => 'cuanto-vale-realmente-mi-casa-precio-mercado.html',
            'material' => false,
            'title' => '¿Cuánto vale realmente mi casa? Precio publicado vs. precio de cierre',
            'meta_title' => '¿Cuánto vale realmente mi casa? Precio vs. cierre',
            'meta_description' => 'El precio de los anuncios no es el precio de venta. Te explicamos, con estudios, cómo fijar un precio que sí venda. Opinión de valor gratuita.',
            'excerpt' => 'Los anuncios son lo que se pide, no lo que se paga. Por qué sobreestimamos nuestra casa y cómo fijar un precio que sí venda.',
            'focus' => 'cuánto vale mi casa',
            'img' => ['A bright living room of a classic 1970s apartment in Colonia del Valle, Mexico City, white walls, navy and gray furniture, framed photos blurred in the background, natural window light, no people',
                'A door frame inside a sunlit Mexico City home with pencil height marks of children growing up, nostalgic and elegant, no people',
                'A tree-lined residential street in Colonia del Valle, Benito Juárez, Mexico City, mid-century houses and modern mid-rise buildings, jacarandas, morning light, no people, no signage',
                'Hands only: an advisor and an owner reviewing printed comparable-property charts and a floor plan on a white table, no faces, no readable text'],
        ],
    ];

    public function up(): void
    {
        $categoria = PostCategory::where('slug', 'vender-tu-propiedad')->value('id');
        $autor = rescue(fn () => BlogAutor::paraNuevo(), null, false) ?? \App\Models\User::where('role', 'admin')->orderBy('id')->value('id');
        if (! $autor) {
            return;   // base vacía (tests)
        }
        foreach (self::POSTS as $slug => $p) {
            $file = database_path('seeders/blog-posts/' . $p['file']);
            if (! file_exists($file) || Post::where('slug', $slug)->exists()) {
                continue;
            }
            $body = file_get_contents($file);
            Post::create([
                'user_id' => $autor, 'title' => $p['title'], 'slug' => $slug, 'excerpt' => $p['excerpt'], 'body' => $body,
                'category_id' => $categoria, 'status' => 'draft', 'published_at' => null,
                'meta_title' => $p['meta_title'], 'meta_description' => $p['meta_description'], 'focus_keyword' => $p['focus'],
                'reading_time' => max(3, (int) ceil(str_word_count(strip_tags($body)) / 200)),
                'image_prompts' => ['featured' => $p['img'][0], 'interior_1' => $p['img'][1], 'interior_2' => $p['img'][2], 'interior_3' => $p['img'][3] ?? null],
                'material_apoyo' => $p['material'], 'ai_generated' => false,
            ]);
        }
    }

    public function down(): void
    {
        Post::whereIn('slug', array_keys(self::POSTS))->where('status', 'draft')->delete();
    }
};
