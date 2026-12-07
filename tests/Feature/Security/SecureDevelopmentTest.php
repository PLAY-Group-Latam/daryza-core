<?php

/*
| REQ-01 · Tests mínimos con base de datos (docs/spec/seguridad-1.md).
*/

use App\Models\Blogs\Blog;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// A-07 · XSS almacenado: el modelo sanitiza al guardar (cubre admin, importaciones y API).
it('guarda el contenido del blog sin script ni onerror', function () {
    $blog = Blog::factory()->create([
        'content' => '<p>Hola</p><img src=x onerror=alert(1)><script>alert(1)</script>',
    ]);

    $raw = DB::table('blogs')->where('id', $blog->id)->value('content');

    expect($raw)->toContain('<p>Hola</p>')->not->toContain('onerror')->not->toContain('<script');
});

// A-03 · Asignación masiva
it('ningún modelo deja todos sus campos asignables', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Models')));

    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $class = 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen(app_path('Models')) + 1));
        if (! class_exists($class) || (new ReflectionClass($class))->isAbstract() || ! is_subclass_of($class, Illuminate\Database\Eloquent\Model::class)) {
            continue;
        }

        // Los Pivot de Laravel traen $guarded = [] y solo se escriben con attach/sync de IDs.
        if (is_subclass_of($class, Illuminate\Database\Eloquent\Relations\Pivot::class)) {
            continue;
        }

        $model = new $class;
        expect($model->getGuarded())->not->toBe([], "{$class} tiene \$guarded = []");
        expect($model->getFillable())->not->toContain('is_admin')->not->toContain('role');
    }
});

it('ignora is_admin y role enviados en un formulario', function () {
    $user = User::factory()->create();

    $user->fill(['name' => 'Nuevo', 'is_admin' => 1, 'role' => 'admin'])->save();

    expect($user->fresh()->getAttributes())->not->toHaveKey('is_admin')->not->toHaveKey('role');
});

// A-05 · CSRF (Laravel omite la verificación en tests; se comprueba la configuración).
it('mantiene CSRF activo en el grupo web sin excepciones', function () {
    $web = app(Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'] ?? [];
    expect($web)->toContain(ValidateCsrfToken::class);

    $except = (new ReflectionProperty(ValidateCsrfToken::class, 'neverVerify'))->getValue();
    expect($except)->toBe([]);
});

// A-06 · Subida maliciosa
it('rechaza un CV svg con script o un php renombrado', function (UploadedFile $file) {
    $this->withHeader('X-Turnstile-Token', 'test-token')->postJson('/api/v1/jobs/items', [
        'firstName' => 'Ana', 'lastName' => 'Prueba', 'email' => 'ana@example.com', 'phone' => '999999999',
        'area' => 'Ventas', 'position' => 'Asesor', 'location' => 'Lima', 'employmentStatus' => 'Disponible',
        'acceptedPolicy' => true, 'cv' => $file,
    ])->assertStatus(422)->assertJsonValidationErrors('cv');
})->with([
    'svg' => fn () => realUpload('cv.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'php como pdf' => fn () => realUpload('cv.pdf', '<?php system($_GET["c"]); ?>'),
    'php como jpg' => fn () => realUpload('cv.jpg', '<?php system($_GET["c"]); ?>'),
]);

/**
 * UploadedFile real: el tipo MIME se detecta por contenido (UploadedFile::fake() lo deduce del nombre).
 */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'req01');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

// A-08 / A-10 · Error forzado
it('responde un error genérico sin stack trace', function () {
    config(['app.debug' => false]);
    Route::get('/api/v1/__req01-error', fn () => throw new RuntimeException('detalle-interno-secreto'))->middleware('api');

    $response = $this->getJson('/api/v1/__req01-error');

    $response->assertStatus(500);
    expect($response->getContent())->not->toContain('detalle-interno-secreto')->not->toContain('trace');
});

// A-02 · SQLi en filtros y búsqueda (la búsqueda usa funciones de PostgreSQL).
it('no altera la consulta con payloads de inyección en la búsqueda de blogs', function (string $payload) {
    Blog::factory()->create(['visibility' => true]);

    $this->getJson('/api/v1/blogs?search='.urlencode($payload))
        ->assertOk()
        ->assertJsonPath('data.data', []);
})->with(["' OR 1=1--", '1; DROP TABLE users--'])
    ->skip(fn () => DB::getDriverName() !== 'pgsql', 'Requiere PostgreSQL (to_tsvector)');

it('ignora un orden no permitido en el catálogo', function (string $sort) {
    $this->getJson('/api/v1/products?sort='.urlencode($sort))->assertOk();
})->with(['password', '(SELECT 1)'])
    ->skip(fn () => DB::getDriverName() !== 'pgsql', 'Requiere PostgreSQL');
