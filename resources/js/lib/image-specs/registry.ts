import type { ImageFormat, ImageSpec, ImageVariantSpec } from './types';

/**
 * Registro de especificaciones de imagen de "Contenido General".
 *
 * Las medidas salen de lo que realmente pinta el Store (darysa-store):
 *  - HeroBanner / PromotionalBanner / Carrusel del home: ver comentarios de cada helper.
 * Las medidas son el tamaño exacto que se pinta en una pantalla de escritorio grande (~1680 px)
 * y, en móvil, el doble del tamaño en celular de 390 px (para pantallas retina).
 *
 * El peso máximo (duro) ya no se define por campo: es único por tipo de archivo
 * (imagen 2 MB, SVG 512 KB, video 15 MB) y vive en `limits.ts`, espejo de
 * App\Support\UploadLimits. Aquí solo se define el peso RECOMENDADO.
 */

const RASTER: readonly ImageFormat[] = ['jpg', 'jpeg', 'png', 'webp'];
const WITH_SVG: readonly ImageFormat[] = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

type Profile = Pick<ImageSpec, 'formats' | 'recommendedKB' | 'maxKB'>;

// Perfiles: formatos y peso recomendado (hero / content / icon).
const HERO: Profile = { formats: RASTER, recommendedKB: 500 };
const CONTENT: Profile = { formats: RASTER, recommendedKB: 300 };
const ICON: Profile = { formats: WITH_SVG, recommendedKB: 100 };

const v = (
    label: string,
    width: number,
    height: number,
    note?: string,
    ratioTolerance?: number,
): ImageVariantSpec => ({ label, width, height, note, ratioTolerance });

/**
 * Banner HeroBanner (nosotros, blog, contacto, trabaja con nosotros, detalle de blog).
 * Store: ancho completo. ≥1024 px: proporción fija con alto máx. 420 px → a partir de 1680 px de
 * ancho mide 1680×420. <1024 px: alto mínimo 200 px → en celular (390 px) mide 390×200.
 */
const heroBanner = (label: string, mobileNote?: string): ImageSpec => ({
    label,
    ...HERO,
    variants: {
        desktop: v(
            'Desktop (≥ 1024 px)',
            1680,
            420,
            'Tamaño exacto en pantallas de 1680 px; en pantallas más grandes se escala. Pon lo importante al centro.',
        ),
        mobile: v(
            'Móvil (< 1024 px)',
            780,
            400,
            mobileNote ??
                'En celular se ve a 390×200 px (el doble para que sea nítida). En tablet se muestra más panorámico: pon lo importante arriba.',
            0.25,
        ),
    },
});

/**
 * Banner PromotionalBanner (home promo y páginas del sistema).
 * Store: ancho completo con alto FIJO: 250 px desde 768 px, 150 px en celular.
 */
const promoBanner = (label: string): ImageSpec => ({
    label,
    ...HERO,
    variants: {
        desktop: v(
            'Desktop (≥ 768 px)',
            1680,
            250,
            'Alto fijo de 250 px; el ancho es el de la pantalla, así que en pantallas angostas se recortan los lados. Pon lo importante al centro.',
            0.3,
        ),
        mobile: v(
            'Móvil (< 768 px)',
            780,
            300,
            'En celular se ve a 390×150 px (el doble para que sea nítida).',
            0.3,
        ),
    },
});

/** Máximo duro del pin del mapa (espejo de UploadLimits::PIN_MAX_KB). */
export const PIN_MAX_KB = 512;

const single = (
    label: string,
    profile: Profile,
    width: number,
    height: number,
    note?: string,
): ImageSpec => ({
    label,
    ...profile,
    variants: { default: v(label, width, height, note) },
});

export const IMAGE_SPECS = {
    // ── HOME ────────────────────────────────────────────────────────────
    'home.modal': single(
        'Imagen del modal',
        // Más estricto que el resto de "contenido": 250 KB bastan a 1200×675 en WebP/JPG.
        { formats: RASTER, recommendedKB: 250 },
        1200,
        675,
        'Se muestra completa, sin recorte.',
    ),
    'home.banner': {
        label: 'Slide del carrusel',
        ...HERO,
        variants: {
            desktop: v(
                'Desktop (≥ 768 px)',
                1660,
                550,
                'Alto máx. 550 px en pantallas grandes: deja lo importante en el centro.',
                0.2,
            ),
            mobile: v(
                'Móvil (< 768 px)',
                800,
                800,
                'Cuadrada, a todo el ancho del celular.',
            ),
        },
    },
    'home.brand': single(
        'Logo de marca',
        ICON,
        240,
        160,
        'Se muestra a ~110 px de ancho.',
    ),
    'home.promoImage': promoBanner('Imagen promocional'),
    'home.promoGrid': {
        label: 'Imagen de la grilla promocional',
        ...CONTENT,
        variants: {
            default: v('Cuadrada', 600, 600),
            square: v('Cuadrada', 600, 600, 'Huecos 1–4.'),
            wide: v('Ancha', 1200, 375, 'Hueco 5.', 0.2),
            portrait: v('Vertical', 600, 800, 'Huecos 6–7.'),
            tall: v(
                'Vertical alta',
                600,
                1650,
                'Hueco 8: ocupa el alto de toda la fila; se recorta al centro.',
                0.35,
            ),
        },
    },
    'home.attribute': single(
        'Ícono de atributo',
        ICON,
        80,
        80,
        'Cuadrado, se muestra a 36–40 px.',
    ),

    // ── FOOTER / HEADER ─────────────────────────────────────────────────
    'footer.logoHeader': single(
        'Logo del header',
        ICON,
        300,
        60,
        'Se muestra a máx. 150×36 px (130 px de ancho en móvil).',
    ),
    'footer.logoFooter': single(
        'Logo del footer',
        ICON,
        366,
        80,
        'Se muestra a 183×40 px (172×40 en móvil).',
    ),
    'footer.bank': single(
        'Logo de banco / medio de pago',
        ICON,
        80,
        60,
        'Se muestra a 40×30 px.',
    ),
    'footer.social': single(
        'Ícono de red social',
        ICON,
        60,
        60,
        'Cuadrado, se muestra a 30–36 px.',
    ),

    // ── NOSOTROS ────────────────────────────────────────────────────────
    'about.banner': heroBanner('Banner de Nosotros'),
    'about.history': single(
        'Imagen del año (historia)',
        CONTENT,
        620,
        827,
        'Se muestra a ≤ 310×413 px.',
    ),
    'about.purpose': single(
        'Imagen de propósito',
        CONTENT,
        800,
        800,
        'Se muestra a 344 px en desktop y ~170 px en móvil.',
    ),
    'about.sustainability': single(
        'Imagen de sostenibilidad',
        CONTENT,
        360,
        360,
        'Cuadrada; se recorta en CÍRCULO de 150 px: centra el sujeto.',
    ),
    'about.formImage': single(
        'Imagen del formulario',
        CONTENT,
        880,
        1173,
        'Se muestra a ≈ 445×593 px en desktop.',
    ),

    // ── BLOG ────────────────────────────────────────────────────────────
    'blog.banner': heroBanner('Banner del blog'),
    // Fuera del CMS de contenido: el backend no usa ContentImageProfiles, por eso el peso máx.
    // (2 MB) es un tope prudente y no un espejo exacto.
    'blog.miniature': single(
        'Miniatura del blog',
        { formats: RASTER, recommendedKB: 300 },
        1252,
        797,
        'Proporción 300:191. En la lista se ve a ~626 px; en las tarjetas se recorta a ~1.9:1: centra el sujeto.',
    ),
    'blog.promo': single(
        'Imagen promocional del blog',
        CONTENT,
        1228,
        700,
        'Solo se usa la imagen Desktop (en móvil se muestra la misma recortada a 16:9).',
    ),

    // ── CONTACTO ────────────────────────────────────────────────────────
    'contact.banner': heroBanner(
        'Banner de contacto',
        'Solo se ve en desktop/tablet ancha en algunas páginas; igualmente súbela en 800×250.',
    ),
    'contact.card': single(
        'Imagen de tarjeta de contacto',
        CONTENT,
        800,
        600,
        'En pantallas XL se muestra a 265×220 px.',
    ),
    'contact.formImage': single(
        'Imagen del formulario',
        CONTENT,
        880,
        1173,
        'En la mayoría de páginas solo se muestra en desktop (≥ 1024 px).',
    ),
    'contact.distributorCard': single(
        'Ícono de tarjeta de distribuidores',
        ICON,
        192,
        192,
        'Cuadrado, se muestra a 80–96 px.',
    ),

    // ── TRABAJA CON NOSOTROS ────────────────────────────────────────────
    'jobs.offer': single(
        'Imagen de la oferta',
        { formats: RASTER, recommendedKB: 300 }, // espejo de StoreJobRequest / UpdateJobRequest
        800,
        800,
        'Cuadrada (1:1). Se alinea arriba al recortar: pon lo importante en la parte superior.',
    ),

    // ── PRODUCTOS ───────────────────────────────────────────────────────
    // Peso máx. espejo de StoreBrandRequest / UpdateBrandRequest (1 MB).
    'product.brand': single(
        'Logo de la marca',
        { formats: WITH_SVG, recommendedKB: 100 },
        240,
        160,
        'Se muestra a 80 px de ancho en móvil, 100 px desde 450 px y 110 px desde XL; el alto es automático y no se recorta.',
    ),
    // Peso máx. espejo de StoreBusinessLineRequest / UpdateBusinessLineRequest (1 MB).
    'product.businessLine': single(
        'Ícono de la línea de negocio',
        { formats: ['svg'], recommendedKB: 50 },
        96,
        96,
        'Cuadrado, se muestra a 48×48 px sin recorte. Al pasar el cursor se pinta en blanco: usa un SVG de un solo color.',
    ),

    // ── MEDIA DE PRODUCTO (variantes y packs) ───────────────────────────
    // Solo imágenes; el video (mp4) tiene su propio tope en el backend.
    'product.media': single(
        'Imagen de variante / pack',
        { formats: RASTER, recommendedKB: 300 },
        1200,
        1200,
        'Cuadrada. En listados, miniaturas y carrito se recorta a 1:1; en el detalle se ve completa (sin recorte, con bandas blancas si no es cuadrada). El primer archivo es el que se muestra en las tarjetas.',
    ),

    // ── LANDINGS ────────────────────────────────────────────────────────
    'landing.banner': {
        label: 'Banner de la landing',
        ...HERO,
        variants: {
            desktop: v(
                'Escritorio (≥ 768 px)',
                1920,
                780,
                'Proporción 32:13. Alto máx. 550 px en pantallas grandes: se recorta arriba y abajo, deja lo importante al centro.',
                0.2,
            ),
            mobile: v(
                'Móvil (< 768 px)',
                1080,
                1080,
                'Cuadrada, a todo el ancho del celular; se recorta al centro.',
            ),
        },
    },
    'landing.brandStory': single(
        'Imagen de la historia de marca',
        CONTENT,
        1344,
        756,
        'Proporción 16:9. Se muestra a ~672×378 px y se recorta al centro si no es 16:9. Se usa la misma imagen en escritorio y móvil.',
    ),
    'landing.feature': single(
        'Imagen de característica',
        { formats: WITH_SVG, recommendedKB: 50 },
        160,
        160,
        'Cuadrada, se muestra a 80×80 px sin recorte.',
    ),
    'landing.knowMore': single(
        'Imagen de la entrada',
        CONTENT,
        1280,
        560,
        'Proporción 16:7. Se muestra completa, sin recorte, con 16 px de margen; si la proporción es otra quedan bandas laterales.',
    ),

    // ── BLOG (formulario del post) ──────────────────────────────────────
    'blog.postBanner': {
        label: 'Banner principal del post',
        formats: RASTER,
        recommendedKB: 500,
        variants: {
            default: v(
                'Banner principal',
                1920,
                480,
                'Se usa igual en escritorio (4:1, alto máx. 420 px) y en móvil (3,2:1, alto mín. 200 px); se recorta al centro. Pon lo importante en la zona central.',
                0.25,
            ),
        },
    },

    // ── DISTRIBUIDORES ──────────────────────────────────────────────────
    'distributor.photo': {
        label: 'Foto del establecimiento',
        formats: RASTER,
        recommendedKB: 300,
        variants: {
            default: v(
                'Foto del establecimiento',
                560,
                256,
                'Se muestra a 280×128 px en el popup del mapa y se recorta al centro.',
                0.3,
            ),
        },
    },
    'distributor.pin': single(
        'Pin global del mapa',
        { formats: WITH_SVG, recommendedKB: 50, maxKB: PIN_MAX_KB },
        128,
        128,
        'Cuadrada. Se muestra a 40 px con forma de pin: la imagen se recorta con esa máscara, centra el motivo.',
    ),

    // ── SEO / AJUSTES ───────────────────────────────────────────────────
    'seo.ogImage': single(
        'Imagen para redes (OG)',
        { formats: RASTER, recommendedKB: 200 },
        1200,
        630,
        'No se ve en el sitio: la usan Facebook, WhatsApp y X al compartir el enlace.',
    ),
    'settings.whatsappIcon': single(
        'Ícono de WhatsApp',
        { formats: WITH_SVG, recommendedKB: 100 },
        192,
        192,
        'Cuadrada, se muestra en un círculo de 64 px: centra el motivo.',
    ),

    // ── SISTEMA ─────────────────────────────────────────────────────────
    'system.banner': promoBanner('Banner del sistema'),
    'system.promoSide': single(
        'Imagen promocional lateral',
        CONTENT,
        500,
        1400,
        'Vertical. Solo se muestra en pantallas XL (≥ 1280 px); el alto varía según los productos.',
    ),
} as const satisfies Record<string, ImageSpec>;

export type ImageSpecKey = keyof typeof IMAGE_SPECS;

export function getImageSpec(key: string): ImageSpec | undefined {
    return (IMAGE_SPECS as Record<string, ImageSpec>)[key];
}
