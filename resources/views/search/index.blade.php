@extends('adminlte::page')

@section('title', 'Hasil Pencarian')

@section('content_header')
<<<<<<< HEAD
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0 text-dark font-weight-bold">Hasil Pencarian</h1>
            @if($query !== '')
                <p class="text-muted mb-0">
                    Menampilkan {{ $totalResults }} hasil untuk <strong>"{{ $query }}"</strong>
                </p>
            @else
                <p class="text-muted mb-0">Masukkan kata kunci pada kolom pencarian di atas.</p>
            @endif
        </div>
    </div>
@stop

@section('content')
    @if($query === '')
        <div class="card">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-search fa-2x mb-3"></i>
                <p class="mb-0">Ketik nama menu, kode PO, supplier, atau sekolah di kolom pencarian.</p>
            </div>
        </div>
    @elseif($totalResults === 0)
        <div class="card">
            <div class="card-body text-center py-5 text-muted">
                <i class="fas fa-search fa-2x mb-3"></i>
                <h5 class="text-dark">Tidak ada hasil ditemukan</h5>
                <p class="mb-0">Tidak ada menu, supplier, PO, atau data distribusi yang cocok dengan <strong>"{{ $query }}"</strong>.</p>
            </div>
        </div>
    @else
        @if($menus->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold mb-0">Menu &amp; Halaman ({{ $menus->count() }})</h3>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($menus as $menu)
                        <a href="{{ route($menu['route']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <span>
                                <i class="{{ $menu['icon'] }} text-primary mr-2"></i>
                                <strong>{{ $menu['label'] }}</strong>
                            </span>
                            <span class="text-muted small">Buka halaman <i class="fas fa-arrow-right ml-1"></i></span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($suppliers->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold mb-0">Supplier ({{ $suppliers->count() }})</h3>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($suppliers as $sup)
                        <a href="{{ route('master.supplier.index', ['search' => $sup->kode]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $sup->nama }}</strong>
                                <span class="badge badge-light border ml-1">{{ $sup->kode }}</span>
                                @if($sup->kategori)
                                    <div class="small text-muted mt-1">{{ $sup->kategori }}</div>
                                @endif
                            </div>
                            <span class="text-muted small">Lihat supplier <i class="fas fa-arrow-right ml-1"></i></span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($purchaseOrders->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold mb-0">Purchase Order ({{ $purchaseOrders->count() }})</h3>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($purchaseOrders as $po)
                        <a href="{{ route('admin.po.show', $po->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $po->kode_po }}</strong>
                                <span class="text-muted ml-2">{{ $po->supplier?->nama ?? '-' }}</span>
                                <div class="small text-muted mt-1">
                                    {{ $po->tanggal_po ? $po->tanggal_po->format('d/m/Y') : '-' }}
                                    &middot; Rp {{ number_format($po->total_harga, 0, ',', '.') }}
                                </div>
                            </div>
                            <span class="badge badge-{{ $po->status === 'selesai' ? 'success' : ($po->status === 'dikirim' ? 'primary' : 'secondary') }}">
                                {{ strtoupper($po->status) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if($distribusis->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold mb-0">Distribusi Makanan ({{ $distribusis->count() }})</h3>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($distribusis as $dist)
                        <a href="{{ route('distribusi.index', ['sekolah' => $dist->nama_sekolah]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $dist->nama_sekolah }}</strong>
                                <div class="small text-muted mt-1">
                                    Driver: {{ $dist->nama_driver }} &middot; {{ $dist->jumlah_porsi_dikirim }} Porsi
                                </div>
                            </div>
                            <span class="text-muted small">{{ $dist->tanggal ? $dist->tanggal->format('d/m/Y') : '-' }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
=======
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
>>>>>>> 16547f3f2e1a95b8a1f2fbd7f85276ff706088c5
    @endif
@stop
