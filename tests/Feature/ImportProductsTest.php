<?php

namespace Tests\Feature;

use App\Models\ImportRun;
use App\Models\Product;
use App\Services\WooCommerce\DemoStore;
use App\Services\WooCommerce\ProductImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['woocommerce.url' => null, 'woocommerce.per_page' => 10, 'woocommerce.demo_products' => 25]);
    }

    public function test_importa_todas_las_paginas(): void
    {
        $run = app(ProductImporter::class)->run(full: true);

        $this->assertSame('completed', $run->status);
        $this->assertSame(25, $run->created);
        $this->assertSame(25, Product::count());
    }

    public function test_reimportar_actualiza_sin_duplicar(): void
    {
        $importer = app(ProductImporter::class);
        $importer->run(full: true);
        $run = $importer->run(full: true);

        $this->assertSame(0, $run->created);
        $this->assertSame(25, $run->updated);
        $this->assertSame(25, Product::count());
    }

    public function test_limpia_html_y_normaliza_precios(): void
    {
        app(ProductImporter::class)->run(full: true);
        $product = Product::where('woo_id', 1004)->first();

        $this->assertStringNotContainsString('<script', $product->description);
        $this->assertStringNotContainsString('alert(1)', $product->description);
        $this->assertEquals(34.00, $product->regular_price);
        $this->assertEquals(27.20, $product->sale_price);
        $this->assertNull(Product::where('woo_id', 1001)->value('sale_price'));
    }

    public function test_incremental_solo_pide_los_modificados(): void
    {
        $importer = app(ProductImporter::class);
        $importer->run(full: true);

        // Los productos demo se modificaron en enero de 2026: nada es más nuevo que hoy.
        $run = $importer->run();

        $this->assertSame('incremental', $run->mode);
        $this->assertSame(0, $run->created + $run->updated);
    }

    public function test_envia_modified_after_y_autenticacion(): void
    {
        config(['woocommerce.url' => 'https://mitienda.test', 'woocommerce.key' => 'ck_x', 'woocommerce.secret' => 'cs_y']);
        Http::fake(['*' => Http::response([], 200, ['X-WP-TotalPages' => 1])]);

        app(ProductImporter::class)->run(since: now()->setDate(2026, 3, 1)->startOfDay());

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'modified_after=2026-03-01T')
            && str_starts_with($r->header('Authorization')[0], 'Basic '));
    }

    public function test_error_de_la_api_marca_la_importacion_como_fallida(): void
    {
        config(['woocommerce.url' => 'https://mitienda.test']);
        Http::fake(['*' => Http::response(['message' => 'Clave inválida'], 401)]);

        $run = app(ProductImporter::class)->run(full: true);

        $this->assertSame('failed', $run->status);
        $this->assertNotNull($run->error);
        $this->assertSame(0, Product::count());
        $this->assertNull(ImportRun::lastSuccessfulStart());
    }

    public function test_un_producto_malo_no_detiene_el_lote(): void
    {
        config(['woocommerce.url' => 'https://mitienda.test']);
        $good = DemoStore::catalog()[0];
        $bad = ['id' => 9999]; // sin name ni slug
        Http::fake(['*' => Http::response([$bad, $good], 200, ['X-WP-TotalPages' => 1])]);

        $run = app(ProductImporter::class)->run(full: true);

        $this->assertSame('completed', $run->status);
        $this->assertSame(1, $run->failed);
        $this->assertSame(1, Product::count());
    }

    public function test_comando_artisan(): void
    {
        $this->artisan('woocommerce:import-products --full')
            ->expectsOutputToContain('25 nuevos')
            ->assertSuccessful();
    }

    public function test_pantalla_y_boton_de_importar(): void
    {
        $this->get('/')->assertOk()->assertSee('Aún no hay productos');

        $this->post('/importar', ['full' => 1])->assertRedirect('/');

        $this->get('/')->assertOk()->assertSee('Producto de ejemplo 1')->assertSee('25 productos');
    }
}
