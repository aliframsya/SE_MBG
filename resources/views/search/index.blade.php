@extends('adminlte::page')

@section('title', 'Hasil Pencarian')

@section('content_header')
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
    @endif
@stop
