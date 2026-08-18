@php
    $idsVistos = json_decode(request()->cookie('recently_viewed', '[]'), true);
    $idsVistos = is_array($idsVistos) ? $idsVistos : [];
@endphp

@if (!empty($idsVistos))
    @php
        $productosVistos = \App\Models\Producto::with('categoria')
            ->whereIn('id', $idsVistos)
            ->get()
            ->sortBy(fn ($p) => array_search($p->id, $idsVistos))
            ->values();
    @endphp

    @if ($productosVistos->isNotEmpty())
        <div class="row mb-3">
            <div class="col-12">
                <h5 class="fw-bold text-white mb-3"><i class="bi bi-clock-history"></i> Vistos recientemente</h5>
            </div>
        </div>
        <div class="row g-3 mb-5">
            @foreach ($productosVistos as $p)
                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                    <a href="{{ route('catalogo.show', $p) }}" class="text-decoration-none">
                        <div class="card card-product h-100">
                            <img src="{{ $p->imagen_url }}" class="w-100" style="height:140px; object-fit:cover;" alt="{{ $p->nombre }}">
                            <div class="card-body p-2">
                                <p class="small fw-bold text-white mb-0 text-truncate">{{ $p->nombre }}</p>
                                <p class="small text-muted mb-0">₡{{ number_format($p->precio, 0) }}</p>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endif
