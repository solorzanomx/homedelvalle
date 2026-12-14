<?php

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\BlogAutor;
use Illuminate\Database\Migrations\Migration;

/**
 * Serie «material de apoyo» (2026-12-14, docs/funcionalidades/blog-material-apoyo.md): 7 artículos para mandar a un dueño
 * que está decidiendo darnos la exclusiva. Nacen como BORRADOR (Alejandro los revisa, sube imágenes y publica), con la
 * marca material_apoyo, categoría «Vender tu propiedad» y el autor del blog. Nunca pisa un post que ya exista con ese slug.
 * Sin cifra de comisión (Alejandro: «a estas alturas el cliente ya la sabe»). Prompts de imagen sin rostros.
 */
return new class extends Migration
{
    private const POSTS = [
        'que-hacemos-para-vender-tu-propiedad' => [
            'title' => 'Qué hacemos para vender tu propiedad: el proceso completo, paso a paso',
            'meta_title' => 'Qué hace una inmobiliaria para vender tu propiedad',
            'meta_description' => 'Del precio a la firma ante notario: cómo vendemos tu propiedad paso a paso, qué hacemos en cada etapa y cómo te mantenemos informado.',
            'excerpt' => 'Publicar fotos es solo una parte. Este es nuestro proceso completo, desde la opinión de valor hasta la firma.',
            'focus' => 'qué hace una inmobiliaria para vender',
            'img' => ['A tidy dining table in a bright Mexico City apartment with a printed property brochure, floor plan and a set of keys, seen from above, no people',
                'Professional real estate photography setup in an empty bright living room: tripod and camera by the window, no people',
                'Hands only: two people reviewing printed documents on a desk next to a pen and a set of keys, no faces'],
        ],
        'precio-de-salida-publicar-mas-caro' => [
            'title' => '¿Publicar más caro para tener margen de negociación? Por qué el precio de salida decide la venta',
            'meta_title' => '¿Publicar más caro para negociar? El precio de salida',
            'meta_description' => 'Por qué salir caro casi siempre juega en contra: cómo comparan los compradores y cómo se decide un precio de salida con datos.',
            'excerpt' => 'Salir caro «para negociar» suena lógico, pero aleja a los compradores justo cuando hay más interés.',
            'focus' => 'precio de salida para vender una casa',
            'img' => ['A modern apartment building facade in Colonia del Valle, Mexico City, warm afternoon light, no people',
                'A laptop on a wooden desk showing a generic real estate listings page with blurred photos, no people, no readable text',
                'Hands only: a person writing numbers on a notepad next to a calculator, no faces'],
        ],
        'cuanto-tarda-vender-departamento-benito-juarez' => [
            'title' => '¿Cuánto tarda en venderse un departamento en Benito Juárez? Lo que acelera y lo que frena la venta',
            'meta_title' => '¿Cuánto tarda en venderse un departamento en BJ?',
            'meta_description' => 'Cuánto tarda vender un departamento en Benito Juárez, cómo se reparten los tiempos y qué puedes preparar desde hoy para acelerar la venta.',
            'excerpt' => 'Con precio correcto y papeles listos, nuestra meta es vender en 45 a 60 días. Esto es lo que lo acelera y lo que lo frena.',
            'focus' => 'cuánto tarda en venderse un departamento',
            'img' => ['A calm tree-lined street in Colonia Narvarte, Mexico City, with mid-rise residential buildings, morning light, no people',
                'A wall calendar and a set of apartment keys on a kitchen counter, soft natural light, no people',
                'A bright, decluttered apartment living room ready for a visit, plants and natural light, no people'],
        ],
        'cuanto-me-queda-al-vender-mi-casa' => [
            'title' => '¿Cuánto te queda en mano al vender tu casa? Los gastos del vendedor, uno por uno',
            'meta_title' => '¿Cuánto me queda al vender mi casa? Gastos del vendedor',
            'meta_description' => 'Los gastos que paga el vendedor y los que paga el comprador al vender una casa en la CDMX, y cómo saber cuánto te quedará en mano.',
            'excerpt' => 'El precio de venta no es lo que te llevas. Estos son los gastos del vendedor y cómo calcular lo que te queda.',
            'focus' => 'cuánto me queda al vender mi casa',
            'img' => ['A notary office desk in Mexico City with a closed document folder, a fountain pen and a stamp, no people',
                'Hands only: a person organizing property documents and receipts into folders on a desk, no faces',
                'A small calculator, a house key and a printed deed folder on a wooden table, top view, no people'],
        ],
        'visitas-seguras-vender-casa' => [
            'title' => 'Vender tu casa sin abrirle la puerta a cualquiera: cómo cuidamos las visitas',
            'meta_title' => 'Vender tu casa con visitas seguras: cómo las cuidamos',
            'meta_description' => 'Cómo cuidamos tu casa al venderla: compradores revisados antes de visitar, visitas siempre acompañadas y tu privacidad protegida.',
            'excerpt' => 'Abrirle la puerta a desconocidos preocupa. Así filtramos, acompañamos y cuidamos cada visita.',
            'focus' => 'visitas seguras al vender una casa',
            'img' => ['The front door of a classic house in Colonia del Valle, Mexico City, slightly open, warm light, no people',
                'Seen from behind: a real estate agent walking with a visitor through a bright hallway, small in the distance, no faces visible',
                'A set of house keys in a small labeled envelope on a console table by the entrance, no people'],
        ],
        'vender-con-credito-infonavit-requisitos-vendedor' => [
            'title' => 'Si tu comprador paga con crédito o Infonavit: lo que necesitas tener listo',
            'meta_title' => 'Vender con crédito o Infonavit: qué necesita el vendedor',
            'meta_description' => 'Qué necesitas como vendedor si tu comprador paga con crédito bancario, Infonavit o Fovissste, incluida la cuenta bancaria mexicana.',
            'excerpt' => 'Infonavit y Fovissste solo pagan a una cuenta mexicana a nombre del vendedor. Esto es lo que necesitas según cómo pague tu comprador.',
            'focus' => 'vender casa a comprador con Infonavit',
            'img' => ['A bank branch facade on a Mexico City avenue, daytime, people only small in the distance, no faces',
                'Hands only: a person holding a bank card next to printed account statements on a desk, no faces, no readable text',
                'A neat stack of property documents with a pen and reading glasses on a dining table, no people'],
        ],
        'opinion-de-valor-vs-avaluo' => [
            'title' => 'Opinión de valor y avalúo: en qué se diferencian y cuál necesitas para vender',
            'meta_title' => 'Opinión de valor vs. avalúo: cuál necesitas para vender',
            'meta_description' => 'Qué es una opinión de valor, qué es un avalúo, para qué sirve cada uno y cuál necesitas para decidir en cuánto vender tu propiedad.',
            'excerpt' => 'Para decidir en cuánto vender necesitas una opinión de valor. El avalúo llega después, si el comprador paga con crédito.',
            'focus' => 'opinión de valor o avalúo',
            'img' => ['Over-the-shoulder view of a person reviewing a printed property valuation report with charts on a desk, no faces',
                'A measuring tape, a floor plan and a clipboard on the floor of an empty bright apartment, no people',
                'Aerial view of residential streets in Benito Juárez, Mexico City, golden hour, no people visible'],
        ],
        'como-te-informamos-durante-la-venta' => [
            'title' => 'Cómo te mantenemos informado mientras vendemos tu propiedad',
            'meta_title' => 'Cómo te informamos mientras vendemos tu propiedad',
            'meta_description' => 'Tu Portal del cliente, un resumen cada semana y avisos de visitas y ofertas: así sabes en todo momento cómo va la venta de tu propiedad.',
            'excerpt' => 'No tienes que preguntar cómo va la venta: tu portal, un resumen semanal y avisos en el momento.',
            'focus' => 'cómo va la venta de mi propiedad',
            'img' => ['Hands only: a person holding a smartphone showing a generic dashboard with simple charts, blurred, no faces, no readable text',
                'A cozy home office corner with a laptop and a cup of coffee by a window in a Mexico City apartment, no people',
                'A notebook with a weekly checklist and a pen next to a set of keys, top view, no people, no readable text'],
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
            $file = database_path("seeders/blog-posts/material/{$slug}.html");
            if (! file_exists($file) || Post::where('slug', $slug)->exists()) {
                continue;
            }
            $body = file_get_contents($file);
            Post::create([
                'user_id' => $autor, 'title' => $p['title'], 'slug' => $slug, 'excerpt' => $p['excerpt'], 'body' => $body,
                'category_id' => $categoria, 'status' => 'draft', 'published_at' => null,
                'meta_title' => $p['meta_title'], 'meta_description' => $p['meta_description'], 'focus_keyword' => $p['focus'],
                'reading_time' => max(3, (int) ceil(str_word_count(strip_tags($body)) / 200)),
                'image_prompts' => ['featured' => $p['img'][0], 'interior_1' => $p['img'][1], 'interior_2' => $p['img'][2], 'interior_3' => null],
                'material_apoyo' => true, 'ai_generated' => false,
            ]);
        }
    }

    public function down(): void
    {
        Post::whereIn('slug', array_keys(self::POSTS))->where('status', 'draft')->delete();
    }
};
