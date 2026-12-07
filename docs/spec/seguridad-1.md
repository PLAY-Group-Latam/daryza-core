# Spec REQ-01 · Desarrollo seguro (SQLi, XSS e inyección)

Proyecto: web DARYZA (Play Group)
Versión: v1 · 2026-12-07
Aplica a:

| App                 | Stack                | Dominio          |
| ------------------- | -------------------- | ---------------- |
| Web pública         | Next.js (App Router) | dev.daryza.com   |
| Daryza Core (admin) | Laravel              | admin.daryza.com |

---

## Instrucciones para el agente

Tu tarea es **auditar** el código contra los controles de esta spec y **corregir** lo que falte.

1. **Fase 1 · Auditoría (sin modificar código).** Recorre cada control (W-xx para Next.js, A-xx para Laravel). Ejecuta las búsquedas sugeridas, lee cada resultado y decide el estado. Las búsquedas son un punto de partida: revisa también el código relacionado que no aparezca con ellas.
2. **Entrega el reporte** con el formato de la sección "Formato del reporte" y detente para que una persona lo revise.
3. **Fase 2 · Corrección (cuando se apruebe).** Corrige los controles en estado `FALTA` o `PARCIAL`, uno por commit, con el ID en el mensaje (`fix(security): A-02 bindings en reporte de ventas`).
4. Agrega o actualiza los tests de la sección "Tests mínimos".
5. Al terminar, vuelve a ejecutar todas las búsquedas y actualiza el reporte.

Reglas:

- No cambies comportamiento funcional más allá de lo necesario para el control.
- Antes de instalar una dependencia nueva, lístala en el reporte con su motivo.
- Si no puedes determinar si algo es seguro (por ejemplo, de dónde viene un dato), márcalo `PARCIAL` y explica la duda; no lo asumas seguro.
- Nunca desactives un control (CSRF, validación, escape) para que un test pase.
- No pegues secretos ni datos reales en el reporte ni en los tests.

Estados posibles: `OK` · `FALTA` · `PARCIAL` · `N/A` (el patrón no existe en el código; indica cómo lo comprobaste).

---

## Parte 1 · Next.js (web pública)

### W-01 · Validación de entrada en el servidor

Todo dato que llega al servidor (API routes, Server Actions, `searchParams`, `params`, headers, cookies) se valida con un esquema antes de usarse.

Buscar:

```bash
rg -n "export (async )?function (GET|POST|PUT|PATCH|DELETE)" app src
rg -n "[\"']use server[\"']" app src
rg -n "searchParams|request\.json\(\)|formData\(\)" app src
```

Correcto:

- Esquema con Zod (u otra librería equivalente ya usada en el repo) y `safeParse`; si falla, responde `400` con un mensaje genérico.
- Strings con `.trim()` y `.max()`; emails con `.email()`; teléfonos con regex; enums con `z.enum`.
- Se rechazan campos no esperados (`.strict()`) en formularios.
- La validación del cliente no reemplaza a la del servidor.

```ts
const ContactSchema = z
    .object({
        nombre: z.string().trim().min(2).max(100),
        email: z.string().trim().email().max(150),
        telefono: z
            .string()
            .trim()
            .regex(/^[0-9+\s-]{6,20}$/),
        mensaje: z.string().trim().min(5).max(2000),
        aceptaPrivacidad: z.literal(true),
    })
    .strict();

const parsed = ContactSchema.safeParse(await req.json());
if (!parsed.success) {
    return NextResponse.json({ error: 'Datos inválidos' }, { status: 400 });
}
```

### W-02 · `dangerouslySetInnerHTML`

Buscar:

```bash
rg -n "dangerouslySetInnerHTML" app src components
```

Correcto:

- Contenido que viene del usuario, del CMS o de la API del admin → se sanitiza con `isomorphic-dompurify` (o `sanitize-html`) antes de renderizar, con una lista blanca de etiquetas.
- Contenido 100 % estático definido en el código → `OK`; documéntalo en el reporte.
- Si se puede renderizar sin HTML (texto plano o markdown con un renderer seguro), prefiere eso.

```ts
import DOMPurify from "isomorphic-dompurify";
const clean = DOMPurify.sanitize(html, { USE_PROFILES: { html: true } });
<div dangerouslySetInnerHTML={{ __html: clean }} />
```

### W-03 · JSON-LD y scripts inline

Buscar:

```bash
rg -n "application/ld\+json" app src components
rg -n "<Script|<script" app src components
```

Correcto: si el JSON-LD lleva datos dinámicos (nombres de productos, textos del CMS), escapa `<` para que un `</script>` en los datos no cierre la etiqueta.

```ts
const json = JSON.stringify(data).replace(/</g, "\\u003c");
<script type="application/ld+json" dangerouslySetInnerHTML={{ __html: json }} />
```

### W-04 · URLs dinámicas en `href`, `src` y redirecciones

Buscar:

```bash
rg -n "href=\{|src=\{" app src components
rg -n "redirect\(|router\.push\(|window\.location" app src components
```

Correcto:

- Si la URL viene del usuario, del CMS o de la query string, se valida que el protocolo sea `http:`, `https:`, `mailto:` o `tel:`; nunca `javascript:` ni `data:`.
- Las redirecciones con un destino recibido por parámetro (`?next=`, `?redirect=`) solo aceptan rutas relativas internas (empiezan con `/` y no con `//`) o una lista blanca de dominios.

### W-05 · APIs peligrosas del navegador y de JS

Buscar:

```bash
rg -n "eval\(|new Function\(|\.innerHTML\s*=|\.outerHTML\s*=|insertAdjacentHTML|document\.write" app src components
```

Correcto: no se usan con datos externos. Si existen, reemplazar por `textContent` o por JSX.

### W-06 · SQL u otras consultas desde Next.js

Solo si la web accede a una base de datos directamente.

Buscar:

```bash
rg -n "\$queryRawUnsafe|\$executeRawUnsafe|\.query\(\s*`|\.raw\(" app src lib
```

Correcto: consultas parametrizadas (`$queryRaw` con template tag de Prisma, placeholders `$1`/`?`). Nunca concatenar input en la consulta.

### W-07 · Errores y secretos

Buscar:

```bash
rg -n "NEXT_PUBLIC_" .
rg -n "error\.stack|err\.stack|error\.message|err\.message" app/api src/app/api app
rg -n "poweredByHeader" next.config.*
```

Correcto:

- Ninguna variable `NEXT_PUBLIC_*` contiene secretos (API keys privadas, tokens, credenciales).
- Los módulos que usan secretos importan `server-only`.
- Las respuestas de error al cliente son genéricas; el detalle va solo al log del servidor.
- `poweredByHeader: false` en `next.config`.

### W-08 · Consumo de la API del admin

Buscar:

```bash
rg -n "admin\.daryza|API_URL|fetch\(" app src lib
```

Correcto:

- Los datos que vienen de Daryza Core se tratan como no confiables: se validan con esquema (W-01) y el HTML se sanitiza (W-02).
- Si se usa un token para la API, solo existe en el servidor (W-07).

---

## Parte 2 · Laravel (Daryza Core, admin)

### A-01 · Validación de entrada

Buscar:

```bash
rg -n "public function (store|update|destroy|import|upload)" app/Http/Controllers
rg -n "\$request->all\(\)|\$request->input\(\)|request\(\)->all\(\)" app
rg -n "\$request->except\(" app
```

Correcto:

- Cada método que escribe datos usa un Form Request o `$request->validate()` con reglas para **todos** los campos (tipo, `max`, `in:`, `exists:`).
- Se usa `$request->validated()` o `$request->safe()` para crear o actualizar; no `$request->all()`.

```php
public function store(StoreProductoRequest $request)
{
    Producto::create($request->validated());
}
```

### A-02 · SQL crudo e inyección SQL

Buscar:

```bash
rg -n "DB::raw|whereRaw|selectRaw|orderByRaw|havingRaw|groupByRaw" app database routes
rg -n "DB::select\(|DB::statement\(|DB::unprepared\(|DB::insert\(|DB::update\(|DB::delete\(" app database
rg -n "orderBy\(\s*\$|->orderBy\(\$request|sortBy|sort_by|->where\(\$request" app
```

Correcto:

- Todo SQL crudo usa bindings (`?` o `:nombre`) y nunca interpola variables (`"... $var ..."` o `. $var .`).
- Nombres de columnas o direcciones de orden que vienen del request se validan contra una lista blanca.

```php
// Mal
DB::select("SELECT * FROM pedidos WHERE estado = '$estado'");
$q->orderBy($request->sort);

// Bien
DB::select('SELECT * FROM pedidos WHERE estado = ?', [$estado]);
$sort = in_array($request->sort, ['created_at', 'nombre'], true) ? $request->sort : 'created_at';
$dir  = $request->dir === 'asc' ? 'asc' : 'desc';
$q->orderBy($sort, $dir);
```

### A-03 · Asignación masiva

Buscar:

```bash
rg -n "\$guarded\s*=\s*\[\s*\]|Model::unguard|forceFill\(\$request" app
rg -L "\$fillable" app/Models
```

Correcto: cada modelo define `$fillable` con los campos editables; ningún modelo tiene `$guarded = []`. Campos como `is_admin`, `role`, `user_id` no están en `$fillable` si el usuario no debe poder cambiarlos.

### A-04 · Salida sin escapar en Blade

Buscar:

```bash
rg -n "\{!!" resources/views
rg -n "@php.*echo|<\?=|<\?php echo" resources/views
```

Correcto:

- Por defecto se usa `{{ }}`.
- `{!! !!}` solo con contenido ya sanitizado (A-08) o generado 100 % por el código. Documenta cada caso en el reporte.
- Datos que se pasan a JavaScript dentro de Blade usan `@json($data)` o `Js::from($data)`, nunca `{!! json_encode() !!}` ni `'{{ $var }}'` dentro de `<script>`.

### A-05 · CSRF

Buscar:

```bash
rg -n "VerifyCsrfToken|validateCsrfTokens|\$except" app bootstrap
rg -n "<form" resources/views | rg -v "@csrf"
```

Correcto:

- Protección CSRF activa para todas las rutas `web`; la lista de excepciones está vacía o justificada (por ejemplo, webhooks con firma verificada).
- Todo `<form method="POST">` incluye `@csrf`.
- Las rutas que cambian datos no usan `GET`.

### A-06 · Subida de archivos

Buscar:

```bash
rg -n "->store\(|->storeAs\(|->move\(|getClientOriginalName|getClientOriginalExtension|hasFile\(" app
```

Correcto:

- Reglas `file`, `mimes:` (lista blanca: `jpg,jpeg,png,webp,pdf` según el caso) y `max:` (en KB).
- **No se permiten `svg`, `html`, `htm`, `xml`, `php` ni ejecutables**: un SVG puede contener JavaScript (XSS almacenado).
- El nombre se genera en el servidor (`store()` o `Str::uuid()`), nunca con `getClientOriginalName()`.
- Los archivos privados se guardan fuera de `public/` y se sirven con un controlador que verifica permisos.

### A-07 · Contenido enriquecido (WYSIWYG) del admin

Este es el punto crítico entre las dos apps: lo que se escribe en el admin se publica en la web.

Buscar:

```bash
rg -n -i "tinymce|ckeditor|quill|trix|summernote|editorjs|wysiwyg" resources app package.json composer.json
rg -n -i "purifier|clean\(|strip_tags" app
```

Correcto:

- El HTML de editores enriquecidos se sanitiza **en el servidor al guardar** con HTMLPurifier (`mews/purifier`) y una lista blanca de etiquetas y atributos (sin `script`, `iframe` sin lista blanca, `on*`, `style` con `expression`, `javascript:`).
- La web también sanitiza al renderizar (W-02). Las dos capas son obligatorias.

```php
$data['contenido'] = clean($data['contenido'], 'contenido_web');
```

### A-08 · Respuestas de la API hacia la web

Buscar:

```bash
rg -n "Route::(get|post|put|patch|delete)" routes/api.php
rg -n "toArray|JsonResource|response\(\)->json" app/Http
```

Correcto:

- La API usa API Resources y solo expone los campos que la web necesita (sin `password`, tokens, IDs internos innecesarios ni datos personales).
- Los errores en producción no exponen excepciones (`APP_DEBUG=false`).

### A-09 · Otras inyecciones

Buscar:

```bash
rg -n "exec\(|shell_exec\(|system\(|passthru\(|proc_open\(|popen\(|Process::run|new Process\(" app
rg -n "unserialize\(" app
rg -n "Storage::(get|download|delete)\(\s*\$request|response\(\)->download\(\s*\$request|file_get_contents\(\s*\$request|include\s*\(\s*\$|require\s*\(\s*\$" app
```

Correcto:

- Sin comandos del sistema con datos del usuario; si son inevitables, usar `Process` con argumentos en array y lista blanca.
- Sin `unserialize()` de datos externos (usar `json_decode`).
- Sin rutas de archivo construidas con input del usuario (path traversal); usar IDs y buscar la ruta en la base de datos.

### A-10 · Configuración de producción

Buscar:

```bash
rg -n "APP_DEBUG|APP_ENV" .env.example config/app.php docker* Dockerfile* .github
```

Correcto: `APP_DEBUG=false` y `APP_ENV=production` en la configuración de producción (variables de Docker o CI). `.env` no está versionado.

---

## Tests mínimos

Agregar como tests automatizados (Pest/PHPUnit en Laravel; Vitest, Jest o Playwright en Next.js, según lo que ya use el repo):

| Caso                             | Payload                                                           | Resultado esperado                                                   |
| -------------------------------- | ----------------------------------------------------------------- | -------------------------------------------------------------------- |
| XSS reflejado en formularios web | `<script>alert(1)</script>` en cada campo de texto                | `400` o el valor se guarda y se muestra como texto, nunca se ejecuta |
| XSS por atributo                 | `"><img src=x onerror=alert(1)>`                                  | Igual que arriba                                                     |
| XSS almacenado vía admin         | Guardar contenido con `<img src=x onerror=alert(1)>` y `<script>` | El HTML guardado no contiene `onerror` ni `<script>`                 |
| URL peligrosa                    | `javascript:alert(1)` en un campo de URL                          | Rechazado por validación                                             |
| SQLi en filtros y búsqueda       | `' OR 1=1--` y `1; DROP TABLE users--`                            | Sin error SQL, sin resultados extra                                  |
| Orden no permitido               | `?sort=password` o `?sort=(SELECT 1)`                             | Se ignora y usa el orden por defecto                                 |
| Campo extra (asignación masiva)  | `is_admin=1` o `role=admin` en un formulario                      | El campo no se guarda                                                |
| CSRF                             | POST al admin sin token                                           | `419`                                                                |
| Subida maliciosa                 | Archivo `.svg` con `<script>` y `.php` renombrado a `.jpg`        | Rechazado                                                            |
| Error forzado                    | Petición que provoca una excepción                                | Respuesta genérica, sin stack trace                                  |

---

## Formato del reporte

Entregar como `reporte-desarrollo-seguro.md` con esta tabla, ordenada por app y luego por ID:

| ID   | Control                 | Estado | Ubicación                                       | Evidencia                           | Acción              |
| ---- | ----------------------- | ------ | ----------------------------------------------- | ----------------------------------- | ------------------- |
| A-02 | SQL crudo               | FALTA  | `app/Http/Controllers/ReporteController.php:48` | `whereRaw("estado = '$estado'")`    | Pasar a binding `?` |
| W-02 | dangerouslySetInnerHTML | OK     | `components/Footer.tsx:12`                      | HTML estático definido en el código | —                   |

Debajo de la tabla:

1. **Resumen:** cuántos controles `OK`, `FALTA`, `PARCIAL` y `N/A` hay por app.
2. **Hallazgos críticos primero:** cualquier SQLi o XSS explotable con datos del usuario.
3. **Dependencias nuevas propuestas** y por qué.
4. **Dudas** que necesitan una decisión del equipo.

## Criterio de terminado

- Todos los controles en `OK` o `N/A` justificado.
- Tests de la tabla anterior pasando en CI.
- Ninguna búsqueda de esta spec devuelve un caso sin revisar en el reporte.
