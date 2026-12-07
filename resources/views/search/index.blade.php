@extends('adminlte::page')

@section('title', 'Hasil Pencarian')

@section('content_header')
    <h1>Hasil Pencarian{{ $query ? ': "' . $query . '"' : '' }}</h1>
@stop

@section('content')
    <div class="card card-outline card-primary mb-4">
        <div class="card-body">
            <form action="{{ route('dashboard.search') }}" method="GET">
                <div class="input-group">
                    <input type="text" name="q" class="form-control" placeholder="Cari menu, supplier, bahan baku, PO, atau sekolah..." value="{{ $query }}">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search mr-1"></i> Cari
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Halaman / Fitur Terkait --}}
    <div class="card mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-compass mr-1"></i> Menu &amp; Fitur Terkait</h3>
        </div>
        <div class="card-body">
            @if($matchedMenus->isEmpty())
                <p class="text-muted mb-0">Tidak ada menu yang cocok dengan kata kunci "{{ $query }}".</p>
            @else
                <div class="row">
                    @foreach($matchedMenus as $menu)
                        <div class="col-md-4 mb-3">
                            <a href="{{ $menu['route'] }}" class="card h-100 border shadow-sm text-decoration-none text-dark">
                                <div class="card-body d-flex align-items-center">
                                    <div class="mr-3 text-primary">
                                        <i class="{{ $menu['icon'] }} fa-2x"></i>
                                    </div>
                                    <div>
                                        <h6 class="font-weight-bold mb-1">{{ $menu['title'] }}</h6>
                                        <small class="text-muted">{{ $menu['desc'] }}</small>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if($query !== '')
        <div class="row">
            {{-- Supplier --}}
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title"><i class="fas fa-store mr-1"></i> Supplier ({{ $suppliers->count() }})</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                @forelse($suppliers as $s)
                                    <tr>
                                        <td><span class="badge badge-info">{{ $s->kode }}</span></td>
                                        <td>{{ $s->nama }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('master.supplier.index', ['search' => $s->kode]) }}" class="btn btn-xs btn-primary">Lihat</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada supplier yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Bahan Baku --}}
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-cubes mr-1"></i> Bahan Baku ({{ $bahanBakus->count() }})</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                @forelse($bahanBakus as $b)
                                    <tr>
                                        <td><span class="badge badge-secondary">{{ $b->kode }}</span></td>
                                        <td>{{ $b->nama }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('dashboard.master.bahan-baku.index', ['search' => $b->nama]) }}" class="btn btn-xs btn-primary">Lihat</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada bahan baku yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Purchase Order --}}
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Purchase Order ({{ $purchaseOrders->count() }})</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                @forelse($purchaseOrders as $po)
                                    <tr>
                                        <td><span class="badge badge-warning">{{ $po->kode_po }}</span></td>
                                        <td>{{ $po->supplier?->nama ?? '-' }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.po.show', $po->id) }}" class="btn btn-xs btn-info">Detail</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada PO yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Data Sekolah --}}
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-school mr-1"></i> Data Sekolah ({{ $schools->count() }})</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <tbody>
                                @forelse($schools as $sch)
                                    <tr>
                                        <td><strong>{{ $sch->name }}</strong></td>
                                        <td>{{ $sch->city }}</td>
                                        <td class="text-right">
                                            <a href="{{ route('master.school.index') }}" class="btn btn-xs btn-primary">Buka</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada sekolah yang cocok.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
@stop
