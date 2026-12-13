<?php

namespace App\Support;

use App\Models\Post;
use App\Models\SiteSetting;
use App\Models\User;

/**
 * Quién firma los artículos del blog (2026-12-13, docs/funcionalidades/blog-autor-y-compartidos.md).
 * Antes las campañas creaban cada borrador a nombre del primer usuario «admin» = la cuenta de administración del CRM
 * (logo de Home del Valle como foto y, sin puesto, el texto por default «30+ años»). Ahora firma el perfil elegido en
 * Campañas IA → «Autor de los artículos» (el broker, con su foto y su presentación).
 */
class BlogAutor
{
    public static function id(): ?int
    {
        $id = SiteSetting::first()?->blog_autor_user_id;

        return $id && User::whereKey($id)->where('is_active', true)->exists() ? (int) $id : null;
    }

    /** Para un borrador nuevo: el autor elegido o, si no hay, el de antes. */
    public static function paraNuevo(?int $respaldo = null): int
    {
        return self::id() ?? $respaldo ?? (User::where('role', 'admin')->value('id') ?? 1);
    }

    /** Artículos por autor (para reasignar los de la cuenta de administración). @return \Illuminate\Support\Collection */
    public static function porAutor()
    {
        $n = Post::selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->pluck('n', 'user_id');

        return User::whereIn('id', $n->keys())->get()->map(fn ($u) => ['user' => $u, 'n' => (int) $n[$u->id]])->sortByDesc('n')->values();
    }
}
