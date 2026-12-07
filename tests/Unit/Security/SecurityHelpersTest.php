<?php

/*
| REQ-01 · Tests mínimos sin base de datos (docs/spec/seguridad-1.md).
*/

use App\Casts\SafeHtmlJson;
use App\Rules\Security\SafeUrl;
use App\Rules\Security\SafeUrlsInArray;
use App\Support\Security\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

uses(Tests\TestCase::class);

// A-07 · XSS almacenado vía admin
it('elimina script y manejadores on* del HTML enriquecido', function (string $payload) {
    $clean = HtmlSanitizer::clean("<p>Texto</p>{$payload}");

    expect($clean)
        ->toContain('<p>Texto</p>')
        ->not->toContain('<script')
        ->not->toContain('onerror')
        ->not->toContain('alert(1)</script>');
})->with([
    'script' => '<script>alert(1)</script>',
    'img onerror' => '<img src=x onerror=alert(1)>',
    'atributo' => '"><img src=x onerror=alert(1)>',
    'svg' => '<svg onload=alert(1)></svg>',
    'iframe' => '<iframe src="https://evil.example"></iframe>',
]);

it('elimina enlaces javascript: y conserva el formato de Tiptap', function () {
    $clean = HtmlSanitizer::clean(
        '<a href="javascript:alert(1)">x</a>'
        .'<p style="text-align:center"><span style="color:#ff0000">rojo</span></p>'
        .'<a href="https://daryza.com" target="_blank">ok</a>'
    );

    expect($clean)
        ->not->toContain('javascript:')
        ->toContain('text-align:center')
        ->toContain('color:#ff0000')
        ->toContain('href="https://daryza.com"')
        ->toContain('noopener');
});

it('no altera textos planos dentro de contenido JSON', function () {
    expect(HtmlSanitizer::cleanRecursive(['titulo' => 'A < B & C', 'body' => '<p onclick="x()">Hola</p>']))
        ->toBe(['titulo' => 'A < B & C', 'body' => '<p>Hola</p>']);
});

it('el cast SafeHtmlJson sanitiza al guardar', function () {
    $model = new class extends Model {};
    $stored = (new SafeHtmlJson)->set($model, 'content', ['body' => '<img src=x onerror=alert(1)>'], []);

    expect($stored)->not->toContain('onerror');
});

// W-04 · URL peligrosa
it('rechaza URLs con protocolos peligrosos', function (string $url) {
    expect(Validator::make(['url' => $url], ['url' => [new SafeUrl]])->fails())->toBeTrue();
})->with(['javascript:alert(1)', 'JaVaScRiPt:alert(1)', " java\tscript:alert(1)", 'data:text/html,<script>alert(1)</script>', 'vbscript:msgbox(1)']);

it('acepta URLs http, https, mailto, tel y rutas relativas', function (string $url) {
    expect(Validator::make(['url' => $url], ['url' => [new SafeUrl]])->passes())->toBeTrue();
})->with(['https://daryza.com', 'http://daryza.com', 'mailto:ventas@example.com', 'tel:+51999999999', '/productos', '#contacto']);

it('valida URLs anidadas en contenido del CMS', function () {
    $content = ['banner' => ['items' => [['link_url' => 'javascript:alert(1)']]]];

    expect(Validator::make(['content' => $content], ['content' => [new SafeUrlsInArray]])->fails())->toBeTrue();
});
