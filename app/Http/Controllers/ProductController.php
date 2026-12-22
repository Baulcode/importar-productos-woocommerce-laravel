<?php

namespace App\Http\Controllers;

use App\Models\ImportRun;
use App\Models\Product;
use App\Services\WooCommerce\ProductImporter;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('sku', 'like', "%$term%")
            ))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'runs' => ImportRun::latest('started_at')->limit(5)->get(),
            'total' => Product::count(),
        ]);
    }

    public function import(Request $request, ProductImporter $importer)
    {
        $run = $importer->run(full: $request->boolean('full'));

        return redirect()->route('products.index')->with(
            $run->status === 'completed' ? 'ok' : 'error',
            $run->status === 'completed'
                ? "Importación {$run->mode}: {$run->created} nuevos y {$run->updated} actualizados."
                : "La importación falló: {$run->error}",
        );
    }
}
