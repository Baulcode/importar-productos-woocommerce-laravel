# Importar productos de WooCommerce a Laravel

Proyecto de ejemplo en Laravel 12 que importa el catálogo de una tienda WooCommerce mediante su API REST: lectura paginada, sincronización incremental, limpieza del HTML, historial de importaciones y ejecución programada. Incluye una tienda de demostración para probarlo sin tener una tienda real.

## Características

- Cliente HTTP con autenticación básica, reintentos y paginación (`X-WP-TotalPages`).
- Importación completa o incremental (`modified_after`).
- Sin duplicados: `woo_id` único y actualización por producto.
- Descripciones limpias (sin `script` ni `style`) y precios normalizados.
- Un producto con errores no detiene el lote; el historial guarda nuevos, actualizados y fallos.
- Comando `php artisan woocommerce:import-products [--full] [--since=]` y tarea programada cada hora.
- Panel con listado, buscador por nombre o SKU y botones de importación.
- 11 pruebas automáticas.

## Capturas

![Panel de Laravel con el listado de productos importados de WooCommerce](docs/panel-productos-importados-woocommerce.png)

![Búsqueda de un producto por SKU y historial de importaciones](docs/buscar-producto-sku-importado.png)

![Importación fallida registrada con su mensaje de error en el historial](docs/importacion-fallida-historial.png)

## Requisitos

- PHP 8.3 o superior con `pdo_sqlite`
- Composer

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Abre http://127.0.0.1:8000 y pulsa **Importación completa**. No hace falta usuario.

Para usar tu tienda real, añade al `.env`:

```
WOOCOMMERCE_URL=https://tu-tienda.com
WOOCOMMERCE_KEY=ck_xxxxxxxx
WOOCOMMERCE_SECRET=cs_xxxxxxxx
```

## Uso

```bash
php artisan woocommerce:import-products          # solo lo modificado desde la última corrida correcta
php artisan woocommerce:import-products --full   # todo el catálogo
php artisan test                                 # pruebas
```

Para la ejecución automática, programa el cron `* * * * * php /ruta/artisan schedule:run`.

## Artículos relacionados

| Artículos | Artículos |
|---|---|
| [Cómo consumir APIs externas en Laravel con HTTP Client](https://www.baulphp.com/blog/consumir-apis-externas-laravel-http-client/) | [Laravel vs Shopify vs WooCommerce: ¿cuál elegir para tu ecommerce?](https://www.baulphp.com/blog/laravel-vs-shopify-vs-woocommerce/) |
| [Cómo proteger una API REST en Laravel: seguridad y permisos](https://www.baulphp.com/blog/proteger-api-rest-laravel/) | [Laravel Excel: importar y exportar archivos Excel](https://www.baulphp.com/blog/laravel-excel-importar-exportar/) |
| [Cómo administrar varias tiendas PrestaShop desde Laravel](https://www.baulphp.com/blog/administrar-tiendas-prestashop-laravel/) | [Laravel vs WooCommerce vs PrestaShop: ¿cuál conviene para tu negocio?](https://www.baulphp.com/blog/laravel-vs-woocommerce-vs-prestashop/) |
| [Cómo instalar Aimeos en Laravel 12 y crear tu tienda online](https://www.baulphp.com/blog/instalar-aimeos-laravel-12/) | [Seguridad en ecommerce PHP: cómo evitar ataques y fraudes](https://www.baulphp.com/blog/seguridad-en-ecommerce-php/) |
| [Laravel: cómo registrar y auditar las acciones de los usuarios paso a paso](https://www.baulphp.com/blog/registrar-auditar-acciones-usuarios-laravel/) | [Checkout de una sola página en Laravel 12 paso a paso](https://www.baulphp.com/blog/checkout-una-sola-pagina-laravel-12/) |
| [Cómo integrar Yape y Plin en tu tienda Laravel](https://www.baulphp.com/blog/integrar-yape-plin-tienda-laravel/) | [Exportar archivos CSV en PHP usando fputcsv()](https://www.baulphp.com/blog/exportar-archivos-csv-php-usando-fputcsv/) |

## Licencia

MIT
