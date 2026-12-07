# Imágenes de "Contenido General": medidas, formatos y pesos

Fuente de verdad:

| Capa | Archivo | Qué define |
|---|---|---|
| Admin (guía + validación cliente) | `resources/js/lib/image-specs/registry.ts` | medidas por variante, formatos, peso **recomendado** y **máximo** |
| Admin (UI) | `components/custom-ui/image-spec/` (`ImageSpecHint`, `useImageSpec`, `FramedUpload`) y prop `spec` de `Upload` / `ResponsiveBannerEditor` | guía visual y avisos |
| Backend (límite duro) | `app/Rules/Web/Content/ContentImageProfiles.php` | formatos y `max_kb` por perfil |

**Alcance backend:** `ContentImageProfiles` solo lo usa `ContentRule`, que solo se aplica en
`Http/Web/Requests/Content/ContentRequest` (`PUT /content/update/{slug}/{type}/{id}`). Ninguna otra ruta cambia.

## Política

- Formato no permitido o peso > máximo → **bloquea** (cliente y backend, mismos valores).
- Peso > recomendado, proporción distinta o resolución baja → **solo advierte** (nunca bloquea).
- Valores ya guardados en BD (strings/URLs) no se validan: solo archivos nuevos.

## Perfiles backend (antes → ahora)

| Perfil | Formatos | Máx. | Antes |
|---|---|---|---|
| `hero` (banners desktop/mobile, slides) | jpg, jpeg, png, webp | 2 MB | banner 5 MB (`image`); slides/promo/items **sin validar** |
| `content` (cards, formularios, modal, promos, historia…) | jpg, jpeg, png, webp | 1.5 MB | cards 2 MB; `form_image`/`imagen` 20 MB con svg/mp4/pdf/gif; items/years **sin validar** |
| `icon` (logos, redes, bancos, marcas, atributos) | jpg, jpeg, png, webp, svg | 512 KB | banks 2 MB; logos 20 MB; brands/socials/atributos **sin validar** |
| `video` (`src_video`, `video`) | mp4, webm | 15 MB | 20 MB (single) / sin validar (slides) |

Además `php.ini`/nginx permiten hasta 100 MB (`infrastructure/`); es el techo de transporte, no de negocio.
Nota: la regla `image` de Laravel 12 rechaza SVG, aunque el editor de logos lo sugería; ahora el perfil `icon` lo acepta explícitamente.

## Adoptar en otro módulo

```tsx
<Upload spec="home.modal" ... />                 // guía + validación incluidas
<ResponsiveBannerEditor spec="about.banner" />   // variantes desktop / mobile
const { check, accept } = useImageSpec('footer.social', { notify: true }); // inputs propios
```
Para un módulo nuevo: añadir su clave en `IMAGE_SPECS` y, si necesita otro límite, un perfil en `ContentImageProfiles`.
