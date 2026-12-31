<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['site_name', 'site_tagline', 'primary_color', 'secondary_color', 'home_welcome_text', 'logo_path', 'logo_type', 'whatsapp_number', 'contact_email', 'contact_phone', 'address', 'facebook_url', 'instagram_url', 'tiktok_url', 'about_text', 'google_maps_embed', 'hero_image_path', 'hero_heading', 'hero_subheading', 'benefits_section', 'services_section', 'testimonials_section', 'benefits_heading', 'benefits_subheading', 'services_heading', 'services_subheading', 'testimonials_heading', 'testimonials_subheading', 'featured_heading', 'featured_subheading', 'blog_heading', 'blog_subheading', 'cta_heading', 'cta_subheading', 'contact_heading', 'contact_subheading', 'property_listing_template', 'property_detail_template', 'blog_template', 'footer_about', 'footer_bottom_text', 'footer_bottom_links', 'gtm_enabled', 'gtm_id', 'ga_enabled', 'google_analytics_id', 'fb_pixel_enabled', 'facebook_pixel_id', 'custom_head_scripts', 'custom_body_scripts', 'hero_badge', 'hero_cta_text', 'hero_cta_url', 'hero_secondary_cta_text', 'hero_secondary_cta_url', 'business_model_heading', 'business_model_subheading', 'business_model_content', 'business_model_steps', 'stats_heading', 'stats_subheading', 'stats_section', 'servicios_content', 'nosotros_content', 'vender_content', 'navbar_cta_text', 'navbar_cta_url', 'navbar_cta_enabled', 'webhook_enabled', 'webhook_api_key', 'favicon_path', 'logo_path_dark', 'fb_api_enabled', 'fb_app_id', 'fb_app_secret', 'fb_page_id', 'fb_page_access_token', 'fb_ig_user_id', 'fb_ig_username', 'fb_token_revisado_at', 'fb_token_error', 'redes_piloto', 'redes_piloto_por_dia', 'leads_sitio_user_id', 'leads_portales_user_id', 'blog_autor_user_id', 'guias_validadas', 'inflacion_anual_pct', 'inflacion_periodo', 'inflacion_oficial',];

    /** Nunca salen en toArray(): current() cachea toArray() y lo comparte con todas las vistas (2026-12-08). */
    protected $hidden = ['fb_page_access_token', 'fb_app_secret'];
    protected $casts = [
        'guias_validadas' => 'array',
        'benefits_section' => 'array',
        'services_section' => 'array',
        'testimonials_section' => 'array',
        'footer_bottom_links' => 'array',
        'gtm_enabled' => 'boolean',
        'ga_enabled' => 'boolean',
        'fb_pixel_enabled' => 'boolean',
        'webhook_enabled' => 'boolean',
        'business_model_steps' => 'array',
        'stats_section' => 'array',
        'servicios_content' => 'array',
        'nosotros_content' => 'array',
        'vender_content' => 'array',
        'navbar_cta_enabled' => 'boolean',
        'fb_api_enabled'    => 'boolean',
        // Cifrados en la base (2026-12-08; antes en texto plano)
        'fb_page_access_token' => 'encrypted',
        'fb_app_secret'        => 'encrypted',
        'fb_token_revisado_at' => 'datetime',
        'redes_piloto'         => 'boolean',
    ];
    public static function current(): ?self
    {
        $data = cache()->remember('site_settings', 300, function () {
            return static::first()?->toArray();
        });

        if (! $data) {
            return null;
        }

        return (new static)->forceFill($data);
    }

    /**
     * 2026-12-06: número para wa.me SIEMPRE con lada de país. En el sitio se guardaba "5513450978" (10 dígitos) y
     * wa.me lo leía como Brasil (+55): los botones verdes del sitio abrían otro número. 10 dígitos → 52 + número.
     */
    public static function waDigitos(?string $numero): ?string
    {
        $d = preg_replace('/[^0-9]/', '', (string) $numero);
        if ($d === '') {
            return null;
        }
        if (strlen($d) === 13 && str_starts_with($d, '521')) {
            $d = '52' . substr($d, 3);
        }

        return strlen($d) === 10 ? '52' . $d : $d;
    }

    /** `$siteSettings->wa` → dígitos listos para https://wa.me/{wa} */
    public function getWaAttribute(): ?string
    {
        return self::waDigitos($this->whatsapp_number ?: $this->contact_phone);
    }
}
