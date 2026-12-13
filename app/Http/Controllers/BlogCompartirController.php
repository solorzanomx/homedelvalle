<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** POST /blog/compartir — cuenta un clic en Compartir de un artículo (docs/funcionalidades/blog-autor-y-compartidos.md). */
class BlogCompartirController extends Controller
{
    public function __invoke(Request $request)
    {
        $d = $request->validate(['p' => 'required|integer', 'red' => 'required|in:whatsapp,facebook,copiar,nativo']);
        if (! preg_match('/bot|crawl|spider|headless/i', (string) $request->userAgent()) && Post::whereKey($d['p'])->exists()) {
            DB::table('blog_compartidos')->insert(['post_id' => $d['p'], 'red' => $d['red'], 'created_at' => now(), 'updated_at' => now()]);
        }

        return response()->noContent();
    }
}
