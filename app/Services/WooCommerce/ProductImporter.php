<?php

namespace App\Services\WooCommerce;

use App\Models\ImportRun;
use App\Models\Product;
use Carbon\CarbonInterface;
use Throwable;

class ProductImporter
{
    public function __construct(private WooCommerceClient $client) {}

    /** Importa productos. Incremental: solo los modificados desde la última importación correcta. */
    public function run(bool $full = false, ?CarbonInterface $since = null): ImportRun
    {
        $since ??= $full ? null : ImportRun::lastSuccessfulStart();

        $run = ImportRun::create([
            'mode' => $since ? 'incremental' : 'completa',
            'started_at' => now(),
        ]);

        try {
            foreach ($this->client->products($since) as $data) {
                try {
                    $this->upsert($data) ? $run->created++ : $run->updated++;
                } catch (Throwable $e) {
                    // Un producto con datos raros no debe detener todo el lote.
                    $run->failed++;
                    report($e);
                }
            }

            $run->status = 'completed';
        } catch (Throwable $e) {
            $run->status = 'failed';
            $run->error = mb_substr($e->getMessage(), 0, 500);
        }

        $run->finished_at = now();
        $run->save();

        return $run;
    }

    /** @return bool true si el producto se creó, false si se actualizó */
    public function upsert(array $data): bool
    {
        $product = Product::firstOrNew(['woo_id' => $data['id']]);
        $created = ! $product->exists;

        $product->fill([
            'sku' => ($data['sku'] ?? '') ?: null,
            'name' => strip_tags($data['name']),
            'slug' => $data['slug'],
            'type' => $data['type'] ?? 'simple',
            'status' => $data['status'] ?? 'publish',
            'price' => $this->money($data['price'] ?? null),
            'regular_price' => $this->money($data['regular_price'] ?? null),
            'sale_price' => $this->money($data['sale_price'] ?? null),
            'stock_quantity' => $data['stock_quantity'] ?? null,
            'stock_status' => $data['stock_status'] ?? 'instock',
            'short_description' => $this->clean($data['short_description'] ?? null),
            'description' => $this->clean($data['description'] ?? null),
            'permalink' => $data['permalink'] ?? null,
            'image_url' => $data['images'][0]['src'] ?? null,
            'categories' => collect($data['categories'] ?? [])
                ->map(fn ($c) => ['id' => $c['id'], 'name' => $c['name']])
                ->all(),
            'woo_modified_at' => isset($data['date_modified_gmt']) ? $data['date_modified_gmt'].' UTC' : null,
            'synced_at' => now(),
        ])->save();

        return $created;
    }

    /** WooCommerce envía los precios como texto y vacío cuando no hay valor. */
    private function money(mixed $value): ?string
    {
        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : null;
    }

    /** Las descripciones llegan en HTML de WordPress: dejamos solo etiquetas seguras. */
    private function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html);

        return strip_tags($html, '<p><br><strong><em><ul><ol><li><a>');
    }
}
