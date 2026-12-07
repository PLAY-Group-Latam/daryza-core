<?php

namespace App\Rules\Web\Content;

use Illuminate\Http\UploadedFile;

/**
 * Perfiles de subida de archivos de "Contenido General".
 *
 * ÚNICA fuente de verdad de formatos y peso máximo en el backend para el CMS de
 * contenido. Los valores `max_kb` son límites DUROS (la request se rechaza); el
 * peso *recomendado* vive en el Admin (resources/js/lib/image-specs/registry.ts)
 * y solo genera advertencias. Mantener ambos archivos sincronizados.
 *
 * ALCANCE: solo lo consume {@see ContentRule}, que únicamente se usa en
 * App\Http\Web\Requests\Content\ContentRequest (PUT /content/update/...).
 * No afecta a productos, blogs, banners de landing ni a ninguna otra ruta.
 */
final class ContentImageProfiles
{
    public const HERO    = 'hero';     // banners desktop / mobile a todo ancho
    public const CONTENT = 'content';  // imágenes de sección: cards, promos, formularios, modal
    public const MODAL   = 'modal';    // modal promocional del home (1200×675 recomendado)
    public const ICON    = 'icon';     // logos, íconos, redes, bancos, marcas
    public const VIDEO   = 'video';    // video de slide / intro

    /** @var array<string, array{mimes: string[], max_kb: int}> */
    public const PROFILES = [
        self::HERO    => ['mimes' => ['jpg', 'jpeg', 'png', 'webp'],        'max_kb' => 2048],
        self::CONTENT => ['mimes' => ['jpg', 'jpeg', 'png', 'webp'],        'max_kb' => 1536],
        self::MODAL   => ['mimes' => ['jpg', 'jpeg', 'png', 'webp'],        'max_kb' => 1024],
        self::ICON    => ['mimes' => ['jpg', 'jpeg', 'png', 'webp', 'svg'], 'max_kb' => 512],
        self::VIDEO   => ['mimes' => ['mp4', 'webm'],                       'max_kb' => 15360],
    ];

    /**
     * Perfil por defecto de cada tipo de sección (`page_sections.type`).
     * Un tipo ausente cae en CONTENT.
     */
    private const SECTION_PROFILES = [
        'home_modal'              => self::MODAL,
        'home_banner'             => self::HERO,
        'home_brands'             => self::ICON,
        'home_promo_image'        => self::HERO,
        'home_promo_dynamic'      => self::CONTENT,
        'home_attributes'         => self::ICON,
        'footer_logo_header'      => self::ICON,
        'footer_logo_footer'      => self::ICON,
        'footer_contact_info'     => self::ICON,
        'footer_socials'          => self::ICON,
        'nosotros_intro'          => self::VIDEO,
        'blog_promos'             => self::CONTENT,
        'blog_post_promos'        => self::CONTENT,
    ];

    /** Campos que, estén en la sección que estén, son banners a todo ancho. */
    private const HERO_LEAVES = ['src_desktop', 'src_mobile', 'image_desktop', 'image_mobile'];

    /** Secciones cuyos src_desktop/src_mobile son imágenes de tarjeta, no banners. */
    private const NON_HERO_SECTIONS = ['blog_promos', 'blog_post_promos'];

    /** Campos que siempre son video. */
    private const VIDEO_LEAVES = ['src_video', 'video'];

    /** Campos que siempre son imagen de contenido (aunque la sección sea de iconos). */
    private const CONTENT_LEAVES = ['form_image', 'imagen'];

    public static function profileFor(?string $sectionType, string $path): string
    {
        $leaf = substr(strrchr('.' . $path, '.'), 1);

        if (in_array($leaf, self::VIDEO_LEAVES, true)) {
            return self::VIDEO;
        }

        $isBanner = str_starts_with($path, 'banner.')
            || (in_array($leaf, self::HERO_LEAVES, true) && ! in_array($sectionType, self::NON_HERO_SECTIONS, true));

        if ($isBanner) {
            return self::HERO;
        }

        if (in_array($leaf, self::CONTENT_LEAVES, true)) {
            return self::CONTENT;
        }

        return self::SECTION_PROFILES[$sectionType ?? ''] ?? self::CONTENT;
    }

    /** Reglas Laravel para un archivo subido de ese perfil. */
    public static function rulesFor(string $profile): array
    {
        $config = self::PROFILES[$profile];

        return [
            'nullable',
            'file',
            'mimes:' . implode(',', $config['mimes']),
            'max:' . $config['max_kb'],
        ];
    }

    /**
     * Recorre el contenido y devuelve reglas para CADA UploadedFile, con la ruta
     * completa (p. ej. `slides.0.src_mobile`). Cubre también los arrays anidados
     * que antes no tenían validación de tipo ni peso.
     *
     * @return array<string, array>
     */
    public static function rulesForContent(array $content, ?string $sectionType): array
    {
        $rules = [];
        self::walk($content, '', $sectionType, $rules);

        return $rules;
    }

    private static function walk(array $node, string $prefix, ?string $sectionType, array &$rules): void
    {
        foreach ($node as $key => $value) {
            $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if ($value instanceof UploadedFile) {
                $rules[$path] = self::rulesFor(self::profileFor($sectionType, $path));
            } elseif (is_array($value)) {
                self::walk($value, $path, $sectionType, $rules);
            }
        }
    }

}
