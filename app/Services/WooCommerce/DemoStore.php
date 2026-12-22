<?php

namespace App\Services\WooCommerce;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Tienda WooCommerce de mentira para probar sin tener una real.
 * Responde como /wp-json/wc/v3/products: paginada y con modified_after.
 */
class DemoStore
{
    public const URL = 'https://tienda-demo.test';

    public static function register(): void
    {
        Http::fake([
            self::URL.'/wp-json/wc/v3/products*' => fn (Request $request) => self::respond($request),
        ]);
    }

    public static function respond(Request $request): PromiseInterface
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        $perPage = max(1, min(100, (int) ($query['per_page'] ?? 10)));
        $page = max(1, (int) ($query['page'] ?? 1));
        $after = isset($query['modified_after']) ? strtotime($query['modified_after'].' UTC') : null;

        $all = array_values(array_filter(
            self::catalog(),
            fn ($p) => ! $after || strtotime($p['date_modified_gmt'].' UTC') > $after,
        ));

        $totalPages = max(1, (int) ceil(count($all) / $perPage));

        return Http::response(array_slice($all, ($page - 1) * $perPage, $perPage), 200, [
            'X-WP-Total' => count($all),
            'X-WP-TotalPages' => $totalPages,
        ]);
    }

    /** @return array<int, array> */
    public static function catalog(): array
    {
        $categories = [
            ['id' => 15, 'name' => 'Ropa', 'slug' => 'ropa'],
            ['id' => 16, 'name' => 'Accesorios', 'slug' => 'accesorios'],
            ['id' => 17, 'name' => 'Calzado', 'slug' => 'calzado'],
        ];
        $products = [];

        for ($i = 1; $i <= (int) config('woocommerce.demo_products'); $i++) {
            $regular = 20 + $i * 3.5;
            $onSale = $i % 4 === 0;

            $products[] = [
                'id' => 1000 + $i,
                'name' => "Producto de ejemplo $i",
                'slug' => "producto-de-ejemplo-$i",
                'permalink' => "https://tienda-demo.test/producto/producto-de-ejemplo-$i/",
                'type' => 'simple',
                'status' => 'publish',
                'sku' => sprintf('DEMO-%03d', $i),
                'price' => number_format($onSale ? $regular * 0.8 : $regular, 2, '.', ''),
                'regular_price' => number_format($regular, 2, '.', ''),
                'sale_price' => $onSale ? number_format($regular * 0.8, 2, '.', '') : '',
                'manage_stock' => true,
                'stock_quantity' => $i % 7 === 0 ? 0 : 5 * $i,
                'stock_status' => $i % 7 === 0 ? 'outofstock' : 'instock',
                'short_description' => "<p>Resumen del producto $i.</p>",
                'description' => "<p>Descripción larga del <strong>producto $i</strong>.</p><script>alert(1)</script>",
                'categories' => [$categories[$i % 3]],
                'images' => [['id' => 500 + $i, 'src' => "https://tienda-demo.test/wp-content/uploads/producto-$i.jpg"]],
                'date_modified_gmt' => gmdate('Y-m-d\TH:i:s', strtotime('2026-01-01 UTC') + $i * 3600),
            ];
        }

        return $products;
    }
}
