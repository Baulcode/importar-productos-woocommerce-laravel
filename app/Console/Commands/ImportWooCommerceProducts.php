<?php

namespace App\Console\Commands;

use App\Services\WooCommerce\ProductImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ImportWooCommerceProducts extends Command
{
    protected $signature = 'woocommerce:import-products {--full : Importa todo el catálogo} {--since= : Fecha desde la que buscar cambios (Y-m-d H:i)}';

    protected $description = 'Importa productos de WooCommerce usando la API REST';

    public function handle(ProductImporter $importer): int
    {
        $since = $this->option('since') ? Carbon::parse($this->option('since')) : null;
        $run = $importer->run((bool) $this->option('full'), $since);

        if ($run->status === 'failed') {
            $this->error("La importación falló: {$run->error}");

            return self::FAILURE;
        }

        $this->info("Importación {$run->mode}: {$run->created} nuevos, {$run->updated} actualizados, {$run->failed} con error.");

        return self::SUCCESS;
    }
}
