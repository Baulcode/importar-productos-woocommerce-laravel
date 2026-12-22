<?php

namespace App\Services\WooCommerce;

use Carbon\CarbonInterface;
use Generator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class WooCommerceClient
{
    /**
     * Recorre todos los productos, página por página (100 por petición).
     * Con $modifiedAfter solo trae los que cambiaron desde esa fecha.
     *
     * @return Generator<int, array>
     */
    public function products(?CarbonInterface $modifiedAfter = null): Generator
    {
        $page = 1;

        do {
            $query = [
                'per_page' => config('woocommerce.per_page'),
                'page' => $page,
                'orderby' => 'id',
                'order' => 'asc',
                'status' => 'publish',
            ];

            if ($modifiedAfter) {
                $query['modified_after'] = $modifiedAfter->copy()->utc()->format('Y-m-d\TH:i:s');
            }

            $response = $this->http()->get('products', $query)->throw();

            foreach ($response->json() as $product) {
                yield $product;
            }

            $totalPages = (int) $response->header('X-WP-TotalPages');
            $page++;
        } while ($page <= $totalPages);
    }

    protected function http(): PendingRequest
    {
        $url = config('woocommerce.url');

        if (! $url) {
            DemoStore::register();
            $url = DemoStore::URL;
        }

        return Http::baseUrl(rtrim($url, '/').'/wp-json/wc/v3')
            ->withBasicAuth((string) config('woocommerce.key'), (string) config('woocommerce.secret'))
            ->acceptJson()
            ->timeout(config('woocommerce.timeout'))
            ->retry(3, 500, throw: false);
    }
}
