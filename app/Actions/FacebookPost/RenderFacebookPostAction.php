<?php

namespace App\Actions\FacebookPost;

use App\Models\FacebookPost;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;

class RenderFacebookPostAction
{
    public function execute(FacebookPost $post): void
    {
        $post->update(['render_status' => 'rendering', 'render_error' => null]);

        try {
            $html = $this->renderHtml($post);

            $dir  = "facebook/{$post->id}";
            $file = "{$dir}/image.png";

            Storage::disk('public')->makeDirectory($dir);
            $absolutePath = Storage::disk('public')->path($file);

            Browsershot::html($html)
                ->windowSize($post->dims()['w'], $post->dims()['h'])
                ->setChromePath(config('browsershot.chrome_path'))
                ->setNodeBinary(config('browsershot.node_path'))
                ->setNpmBinary(config('browsershot.npm_path'))
                ->addChromiumArguments(['no-sandbox', 'disable-setuid-sandbox', 'disable-dev-shm-usage'])
                ->waitUntilNetworkIdle()
                ->save($absolutePath);

            $post->update([
                'rendered_image_path' => $file,
                'render_status'       => 'done',
                'render_error'        => null,
            ]);

            Log::info('RenderFacebookPostAction: rendered', ['post_id' => $post->id, 'file' => $file]);
        } catch (\Throwable $e) {
            $post->update([
                'render_status' => 'failed',
                'render_error'  => substr($e->getMessage(), 0, 500),
            ]);
            throw $e;
        }
    }

    private function renderHtml(FacebookPost $post): string
    {
        $viewName = "facebook.templates.{$post->template}";

        if (!view()->exists($viewName)) {
            $viewName = 'facebook.templates.fb-dark';
        }

        $logoSrc = $this->logoBase64();
        // Tamaño según el formato (4:5 vertical por default desde 2026-12-08; antes siempre 1200×628)
        $W = $post->dims()['w'];
        $H = $post->dims()['h'];
        $vertical = $H > $W;

        $html = view($viewName, compact('post', 'logoSrc', 'W', 'H', 'vertical'))->render();

        // Prueba social (2026-12-08): un inmueble apartado/vendido/rentado lleva su letrero, con los colores del sitio
        $estado = $post->propiedad()?->status;
        $letrero = ['reserved' => ['RESERVADO', '#d97706'], 'sold' => ['VENDIDO', '#dc2626'], 'rented' => ['RENTADO', '#dc2626']][$estado] ?? null;
        if ($letrero) {
            $html = str_replace('</body>', '<div style="position:absolute;top:56px;left:0;z-index:50;background:' . $letrero[1]
                . ';color:#fff;font:800 44px/1 -apple-system,Arial,sans-serif;letter-spacing:4px;padding:22px 48px 22px 56px;'
                . 'border-radius:0 14px 14px 0;box-shadow:0 8px 24px rgba(0,0,0,.25);">' . $letrero[0] . '</div></body>', $html);
        }

        return $html;
    }

    private function logoBase64(): string
    {
        $setting  = SiteSetting::first();
        $logoPath = $setting?->logo_path;

        if (!$logoPath) {
            return '';
        }

        $absolutePath = Storage::disk('public')->path($logoPath);

        if (!file_exists($absolutePath)) {
            return '';
        }

        $mime = mime_content_type($absolutePath) ?: 'image/png';
        $data = base64_encode(file_get_contents($absolutePath));

        return "data:{$mime};base64,{$data}";
    }
}
