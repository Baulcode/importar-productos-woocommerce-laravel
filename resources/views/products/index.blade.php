<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Productos importados de WooCommerce</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#f4f6fb;margin:0;color:#1f2937}
        .wrap{max-width:1000px;margin:0 auto;padding:28px 16px}
        h1{margin:0 0 4px;font-size:26px} .muted{color:#6b7280;font-size:14px}
        .card{background:#fff;border-radius:10px;box-shadow:0 1px 3px #0001;padding:18px;margin-top:18px}
        table{width:100%;border-collapse:collapse;font-size:14px} th,td{padding:9px 8px;text-align:left;border-bottom:1px solid #eef0f4}
        th{color:#6b7280;font-weight:600} img{width:42px;height:42px;object-fit:cover;border-radius:6px;background:#e5e7eb}
        button{background:#7c3aed;color:#fff;border:0;border-radius:8px;padding:10px 16px;font-weight:600;cursor:pointer}
        button.sec{background:#e5e7eb;color:#111}
        .ok{background:#dcfce7;color:#166534;padding:10px 14px;border-radius:8px;margin-top:14px}
        .error{background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:8px;margin-top:14px}
        .badge{padding:2px 8px;border-radius:99px;font-size:12px;background:#e0e7ff} .out{background:#fee2e2}
        .row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    </style>
</head>
<body>
<div class="wrap">
    <h1>Productos importados de WooCommerce</h1>
    <p class="muted">{{ $total }} productos en la base de datos de Laravel</p>

    @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if(session('error'))<div class="error">{{ session('error') }}</div>@endif

    <div class="card row">
        <form method="post" action="{{ route('products.import') }}">@csrf <button>Importar cambios</button></form>
        <form method="post" action="{{ route('products.import') }}">@csrf <input type="hidden" name="full" value="1"> <button class="sec">Importación completa</button></form>
        <form method="get" style="margin-left:auto"><input name="q" value="{{ request('q') }}" placeholder="Buscar nombre o SKU" style="padding:9px;border:1px solid #d1d5db;border-radius:8px"></form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th></th><th>Producto</th><th>SKU</th><th>Precio</th><th>Stock</th></tr></thead>
            <tbody>
            @forelse($products as $p)
                <tr>
                    <td>@if($p->image_url)<img src="{{ $p->image_url }}" alt="" loading="lazy" onerror="this.style.visibility='hidden'">@endif</td>
                    <td><strong>{{ $p->name }}</strong><br><span class="muted">{{ collect($p->categories)->pluck('name')->join(', ') }}</span></td>
                    <td>{{ $p->sku }}</td>
                    <td>
                        @if($p->sale_price)<s class="muted">{{ number_format($p->regular_price, 2) }}</s> @endif
                        {{ number_format($p->price, 2) }}
                    </td>
                    <td><span class="badge {{ $p->stock_status === 'outofstock' ? 'out' : '' }}">{{ $p->stock_status === 'outofstock' ? 'Agotado' : ($p->stock_quantity ?? 'Disponible') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Aún no hay productos. Pulsa «Importación completa».</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted row" style="margin:12px 0 0">
            <span>Página {{ $products->currentPage() }} de {{ $products->lastPage() }}</span>
            @if($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">« Anterior</a>@endif
            @if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Siguiente »</a>@endif
        </p>
    </div>

    <div class="card">
        <strong>Últimas importaciones</strong>
        <table>
            <thead><tr><th>Inicio</th><th>Modo</th><th>Estado</th><th>Nuevos</th><th>Actualizados</th><th>Errores</th></tr></thead>
            <tbody>
            @forelse($runs as $r)
                <tr><td>{{ $r->started_at->format('d/m/Y H:i') }}</td><td>{{ $r->mode }}</td><td>{{ $r->status }}@if($r->error)<br><span class="muted">{{ \Illuminate\Support\Str::limit($r->error, 70) }}</span>@endif</td><td>{{ $r->created }}</td><td>{{ $r->updated }}</td><td>{{ $r->failed }}</td></tr>
            @empty
                <tr><td colspan="6" class="muted">Sin importaciones todavía.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
