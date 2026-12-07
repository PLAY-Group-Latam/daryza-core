# Reporte de desarrollo seguro

**Fecha:** 7 de diciembre de 2026
**Proyecto:** web DARYZA, con la web pública (`darysa-store`, Next.js) y el panel de administración (`daryza-core`, Laravel)
**Basado en:** `docs/spec/seguridad-1.md` (REQ-01: SQLi, XSS e inyección)

---

## 1. En pocas palabras

Revisamos las dos aplicaciones buscando los problemas de seguridad más comunes en la web: que alguien pueda **meter código malicioso en las páginas** (XSS), **manipular la base de datos** (inyección SQL) o **acceder a archivos privados**.

Encontramos y corregimos dos problemas importantes:

1. El contenido del editor del admin (blogs, empleos, productos, páginas legales) se publicaba en la web **sin limpiar**. Ahora se limpia dos veces.
2. Los **enlaces del CMS** (banners, redes, promociones) aceptaban cualquier cosa, incluso `javascript:`. Ahora solo aceptan enlaces normales.

Además, la web ahora valida los parámetros que llegan por URL y ya no anuncia la tecnología del servidor en cada respuesta.

El equipo decidió **asumir tres riesgos** y dejarlos como están (ver 2.2 y 2.3):

- Los **scripts administrables**: el admin puede publicar cualquier JavaScript en la web.
- Los **CV de los postulantes**, que siguen en almacenamiento público.
- Las **imágenes SVG**, que se siguen pudiendo subir en el admin.

**Resultado:** de 18 controles, **11 están OK**, **4 parciales**, **1 en FALTA por riesgo aceptado** (scripts, W-05) y **2 no aplican**. Lo parcial depende de decisiones del equipo o de trabajo pendiente (ver la sección 4).

---

## 2. Qué hicimos y por qué

### 2.1 Contenido del editor (blogs, empleos, productos, páginas legales)

**El problema:** el editor del admin guarda HTML, y la web lo insertaba tal cual en la página. Si alguien escribía, por ejemplo, `<img src=x onerror=alert(1)>`, ese código se ejecutaba en el navegador de **cada visitante**. Con eso se podrían robar sesiones o redirigir a páginas falsas. Puede pasar con una cuenta de admin comprometida o al pegar contenido de una fuente externa.

**Qué hicimos:** pusimos dos filtros (la spec exige las dos capas):

- **Al guardar, en el admin:** con la librería HTMLPurifier. Solo deja pasar lo que el editor realmente usa: títulos, negritas, colores, alineación, listas, tablas, imágenes y enlaces. Elimina scripts, iframes, eventos `on...` y enlaces `javascript:`. El filtro está en los modelos, así que también cubre importaciones de Excel y cualquier otro camino de guardado.
- **Al mostrar, en la web:** con la librería DOMPurify y las mismas reglas, en los 10 lugares donde se inserta HTML. Esto protege también el contenido viejo que ya está en la base de datos.

**Por qué en los dos lados:** si una capa falla o alguien se la salta, la otra sigue protegiendo.

### 2.2 Scripts administrables (píxeles, Google Tag Manager, etc.)

**El problema:** el admin tiene una sección para agregar scripts que se cargan en toda la web. Aceptaba cualquier JavaScript de cualquier origen. Quien tuviera acceso al admin podía tomar el control de la web para todos los visitantes.

**Decisión del equipo: riesgo aceptado, sin cambios.** Llegamos a implementar una lista de dominios permitidos (`SCRIPTS_ALLOWED_HOSTS`), pero se revirtió por decisión del equipo. La funcionalidad queda como estaba.

**Qué significa:** la seguridad de la web depende de que las cuentas del admin estén bien protegidas. Una cuenta comprometida, o alguien que pegue un script sin revisarlo, puede ejecutar código en el navegador de todos los visitantes.

**Aclaración:** el CORS que ya está configurado **no cubre este caso**. CORS controla quién puede llamar a la API; el navegador no lo aplica a las etiquetas `<script src>`.

**Recomendaciones para reducir el riesgo sin tocar código:**

- Contraseñas fuertes y doble factor en las cuentas del admin (el admin ya tiene doble factor disponible).
- Pocas personas con acceso a la sección de scripts.
- Pegar solo scripts copiados del panel oficial de cada herramienta (GTM, Meta, etc.).

### 2.3 CV de postulantes (riesgo aceptado, sin cambios)

**Lo que encontramos:** los CV se guardan en almacenamiento público (Google Cloud o la carpeta `public` del servidor). Cualquiera que tenga el enlace puede descargarlos, y contienen datos personales. Además, el portal de empleos guarda el archivo con el nombre original que trae.

**Decisión del equipo:** se mantienen públicos. Llegamos a implementar el almacenamiento privado, pero se revirtió por decisión del equipo.

**Lo que sí está bien:** los formularios solo aceptan PDF, DOC y DOCX, con tamaño máximo, y el tipo se detecta por el contenido. Un `.svg` o un `.php` renombrado se rechaza (cubierto por test).

**Qué significa:** la protección de los CV depende de que los enlaces no se filtren. En "Trabaja con nosotros" el nombre del archivo es generado (difícil de adivinar). En el portal de empleos la ruta lleva el ID de la oferta y el nombre original del archivo (por ejemplo `cv-juan-perez.pdf`), así que es más fácil de adivinar. En los dos casos, un enlace compartido por error queda abierto para siempre. Si más adelante se quiere cerrar, la solución es un bucket privado con descarga desde el admin.

### 2.3.1 Imágenes SVG (riesgo aceptado, sin cambios)

Varias secciones del admin aceptan SVG: marcas, líneas de negocio, medios de producto, distribuidores, ícono de WhatsApp y medios del CMS. Un SVG puede contener código. **El equipo decidió seguir permitiéndolos**, porque algunas secciones los necesitan. No se cambió nada.

**Por qué el riesgo es bajo:** los archivos se sirven desde Google Cloud (otro dominio, no `daryza.com`), y la web los muestra con `<img>`, que no ejecuta el código del SVG. Solo se ejecutaría si alguien abre el archivo directamente en el navegador, y aun así en el dominio de Google Cloud.

### 2.4 Enlaces del CMS

**El problema:** los enlaces de banners, promociones y redes sociales se usaban sin revisar. Un enlace `javascript:...` ejecuta código al hacer clic.

**Qué hicimos:**

- **En el admin:** al guardar contenido, se rechaza cualquier enlace que no sea `http`, `https`, `mailto`, `tel` o una ruta interna.
- **En la web:** antes de mostrarlo, cada enlace pasa por el mismo filtro. Si no es válido, se descarta. Se aplicó en 15 componentes y en el buscador.

### 2.5 Parámetros de la URL en la web

**El problema:** valores como `?variant_id=`, `?page=`, `?sort=` o `?search=` se pasaban a la API sin revisar.

**Qué hicimos:** cada página valida sus parámetros con la librería Zod, que ya estaba en el proyecto: tipo, largo máximo y caracteres permitidos. Si un valor no es válido, se ignora y se usa el valor por defecto. Además corregimos un error real: `?page=abc` producía `NaN` en la página de empleos.

### 2.6 Otros ajustes

- **Cabecera `X-Powered-By`:** la web anunciaba "Next.js" en cada respuesta, lo que da pistas a un atacante. Se desactivó.
- **Validación del formulario de scripts:** ahora tiene un tamaño máximo y usa solo los datos validados.

### 2.7 Lo que revisamos y ya estaba bien

- **Inyección SQL:** todas las consultas manuales usan parámetros seguros, y el orden del catálogo solo acepta valores conocidos.
- **Protección CSRF** activa en todo el admin.
- **Vistas del admin:** no imprimen HTML sin escapar.
- **Asignación masiva:** ningún modelo permite asignar campos sensibles como `is_admin` o `role`.
- **Comandos del sistema:** no se ejecutan comandos con datos de usuarios ni se leen archivos a partir de rutas que mande el usuario.
- **Producción:** corre con `APP_DEBUG=false`, y el archivo `.env` no está en Git.
- **Variables públicas:** las `NEXT_PUBLIC_*` de la web no contienen secretos.

---

## 3. Cómo lo comprobamos

- **Tests automáticos nuevos en el admin:** se agregaron en `tests/Unit/Security` y `tests/Feature/Security`, con los ataques que pide la spec:
  - Contenido con `<script>` y `onerror`.
  - Enlaces `javascript:`.
  - Un `.svg` con código y un `.php` renombrado a `.pdf` o `.jpg`.
  - Campos extra como `is_admin`.
  - Errores que no deben mostrar detalles internos.
- **Resultado:** 28 tests pasan. 4 quedan pendientes porque necesitan PostgreSQL y CI usa SQLite.
- **Sin efectos secundarios:** el resto de la suite da el mismo resultado que antes de los cambios. Los 6 tests que fallan ya fallaban antes.
- **Web:** compila sin errores, y el chequeo de tipos, el linter y el formato pasan. La web no tiene un framework de tests, así que los filtros se probaron con un script aparte usando los mismos ataques.

---

## 4. Qué falta

### 4.1 Para poder desplegar (infraestructura)

| # | Tarea | Por qué |
| --- | --- | --- |
| 1 | (Opcional) Volver a guardar el contenido existente para que también quede limpio en la base. | La web ya lo limpia al mostrarlo, pero así queda limpio en origen. |
| 2 | Correr los tests en un entorno con PostgreSQL. | Para ejecutar los 4 tests pendientes (inyección SQL en búsqueda y orden). |

### 4.2 Decisiones que necesitamos del equipo

1. **¿Quién puede editar scripts?** Como se asumió el riesgo, recomendamos al menos limitar quién tiene acceso a esa sección. Hoy cualquier usuario del admin puede editarla.
2. **¿Los adjuntos del libro de reclamaciones y de contacto también se quedan públicos?** Están en la misma situación que los CV. Si aplica la misma decisión, se documenta como riesgo aceptado.
3. **¿Qué datos necesita la web de cada endpoint de la API?** Algunas respuestas devuelven más campos de los necesarios. Hay que definirlo para recortarlas.
4. **¿El equipo de contenido usa algo más en el editor?** El filtro deja lo que el editor ofrece hoy. Si usan algo especial (por ejemplo, videos incrustados), hay que agregarlo a la lista permitida.

### 4.3 Trabajo técnico pendiente (sin urgencia)

- **Validar las respuestas de la API en la web (W-08):** hoy solo se confía en los tipos de TypeScript. Se puede hacer de forma gradual, endpoint por endpoint.
- **Completar el inventario de validaciones del admin (A-01):** agregar límites de tamaño a los textos largos y revisar los controladores que no usan Form Requests.
- **Recortar los datos que devuelve la API (A-08):** depende de la decisión 3.
- **Revisar dependencias vulnerables:** `composer audit` reporta 104 avisos en librerías que ya estaban instaladas. Está fuera de esta spec, pero conviene revisarlo.
- **Tests de la web:** proponemos agregar `vitest` para automatizar las pruebas de la web.

---

## 5. Dependencias nuevas

| Librería | Dónde | Para qué |
| --- | --- | --- |
| `mews/purifier` ^3.4 | Admin (Laravel) | Limpiar el HTML del editor al guardar. |
| `isomorphic-dompurify` ^3.19 | Web (Next.js) | Limpiar el HTML antes de mostrarlo. Se usó la v3 porque la v4 pide una versión de Node más nueva que la local. |

Ambas fueron aprobadas antes de instalarlas.

---

## 6. Detalle técnico por control

Tabla en el formato que pide la spec. Estados: **OK** = cumple · **PARCIAL** = cumple en parte · **FALTA** = no cumple · **N/A** = no aplica.

### Resumen

| App | OK | PARCIAL | FALTA | N/A |
| --- | ---: | ---: | ---: | ---: |
| Web (W) | 5 | 1 | 1 (riesgo aceptado) | 1 |
| Admin (A) | 6 | 3 | 0 | 1 |

Antes de las correcciones, la web tenía 0 OK, 5 PARCIAL y 2 FALTA; el admin tenía 5 OK, 2 PARCIAL y 2 FALTA.

### Web pública (darysa-store)

| ID | Control | Estado | Ubicación | Evidencia | Acción |
| --- | --- | --- | --- | --- | --- |
| W-01 | Validación de entrada | OK | `src/lib/security/search-params.ts`; páginas `producto/[slug]`, `productos`, `trabajos`, `blog`, `recuperar-contrasena` | No hay Route Handlers ni Server Actions. Los `searchParams` pasan por esquemas Zod; los inválidos se descartan. | — |
| W-02 | `dangerouslySetInnerHTML` | OK | `src/lib/security/sanitize-html.ts` + 10 usos | Todo HTML del CMS/API pasa por DOMPurify con lista blanca. | — |
| W-03 | JSON-LD y scripts inline | OK | `CheckoutGatewayRetryView.tsx:92` | No hay JSON-LD. El único `<Script>` carga Niubiz desde una variable de entorno fija. | Si se agrega JSON-LD, escapar `<`. |
| W-04 | URLs dinámicas | OK | `src/lib/security/safe-url.ts`; 15 componentes y el buscador | `safeHref()` descarta protocolos peligrosos. El login ya usaba `resolveSafeRedirect`. | — |
| W-05 | Scripts / APIs peligrosas | FALTA (riesgo aceptado) | `src/common/hooks/useDynamicScripts.ts`; core `app/Http/Web/Controllers/Settings/ScriptController.php` | Los scripts del admin se ejecutan en la web sin restricción de origen. Por diseño se ejecuta JavaScript administrable. El equipo asumió el riesgo; la lista de dominios se revirtió. `template.innerHTML` en el hook es inerte. | Ver 2.2 y la decisión 4.2.1. |
| W-06 | SQL desde Next.js | N/A | `src` | Sin coincidencias; la web solo consume la API. | — |
| W-07 | Errores y secretos | OK | `next.config.ts`, `src/app/error.tsx` | Se agregó `poweredByHeader: false`. Sin secretos en `NEXT_PUBLIC_*`; detalle de errores solo en desarrollo. | — |
| W-08 | Consumo de la API | PARCIAL | `src/lib/apiServer.ts`, `src/modules/**/services` | HTML, URLs y scripts ya se tratan como no confiables. Falta validar las respuestas JSON con esquema. | Ver 4.3. |

### Admin (daryza-core)

| ID | Control | Estado | Ubicación | Evidencia | Acción |
| --- | --- | --- | --- | --- | --- |
| A-01 | Validación de entrada | PARCIAL | `app/Http/Web/Controllers/Settings/ScriptController.php:33-62` y otros controladores | No hay `$request->all()`. El `content` de los scripts se valida solo como `required|string`, sin `max`. Faltan límites en textos largos y el inventario completo. | Ver 4.3. |
| A-02 | SQL crudo | OK | `ProductFilterService.php:180-212`, `BlogController.php:26-36`, `CouponService.php:256-268` | Todo con bindings `?`; el orden solo acepta valores conocidos. | — |
| A-03 | Asignación masiva | OK | `app/Models/**` | Todos con `$fillable`. `ProductBusinessLinePivot` es un pivot que solo se escribe con IDs. | — |
| A-04 | Blade sin escapar | OK | `resources/views/**` | Sin `{!! !!}` ni `<?=`. | — |
| A-05 | CSRF | OK | `bootstrap/app.php` | Activo en el grupo `web` y sin excepciones (cubierto por test). | — |
| A-06 | Subida de archivos | PARCIAL | `app/Http/Web/Services/JobsPortal/ApplicationCvStorageService.php`, `app/Http/Web/Services/Leads/JobsService.php:53`, `app/Http/Api/v1/Services/Leads/JobsService.php`; requests con SVG | Las reglas `file`/`mimes`/`max` de los CV están bien (test de subida maliciosa). CV, reclamos y contacto quedan en almacenamiento público: **riesgo aceptado** por el equipo para los CV. Los uploads SVG también quedan como **riesgo aceptado**. | Ver 2.3, 2.3.1 y la decisión 4.2.2. |
| A-07 | Sanitización WYSIWYG | OK | `config/purifier.php`, `app/Support/Security/HtmlSanitizer.php`, `app/Casts/*`, 5 modelos | HTMLPurifier al guardar, desde el modelo. | — |
| A-08 | Respuestas de la API | PARCIAL | `ContentApiController.php`, `JobsPortalApiController.php:160-171` | Algunas respuestas exponen más campos de los necesarios. Los errores en producción son genéricos. | Decisión 4.2.4. |
| A-09 | Otras inyecciones | N/A | `app/**` | Sin comandos del sistema, `unserialize` ni rutas de archivo construidas desde el request. | — |
| A-10 | Configuración de producción | OK | `docker-compose.yml:38-39`, `.gitignore` | `APP_DEBUG=false`, `APP_ENV=production`; `.env` fuera de Git. | Confirmar en el despliegue real. |

---

## 7. Archivos modificados por control

Los cambios todavía **no están commiteados**. La spec pide un commit por control, con el ID en el mensaje (por ejemplo, `fix(security): A-07 sanitizar HTML del editor`).

**Admin (daryza-core)**

- **A-07:**
  - `composer.json`, `composer.lock`
  - `config/purifier.php`
  - `app/Support/Security/HtmlSanitizer.php`
  - `app/Casts/SafeHtml.php`, `app/Casts/SafeHtmlJson.php`
  - Modelos `Blog`, `Job`, `Product`, `ProductPack`, `SectionContent`
- **W-04:**
  - `app/Rules/Security/SafeUrl.php`, `app/Rules/Security/SafeUrlsInArray.php`
  - `ContentRequest.php`
- **Tests:**
  - `tests/Unit/Security/SecurityHelpersTest.php`
  - `tests/Feature/Security/SecureDevelopmentTest.php`

**Web (darysa-store)**

- **W-02:**
  - `package.json`, `pnpm-lock.yaml`
  - `src/lib/security/sanitize-html.ts`
  - Los 9 componentes con `dangerouslySetInnerHTML`
- **W-04:**
  - `src/lib/security/safe-url.ts`
  - 15 componentes y el buscador
- **W-01:**
  - `src/lib/security/search-params.ts`
  - 5 páginas
- **W-07:**
  - `next.config.ts`
