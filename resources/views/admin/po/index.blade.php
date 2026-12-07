@extends('adminlte::page')

@section('title', 'Purchase Order (PO)')

@section('content_header')
    <h1>Daftar Purchase Order</h1>
@stop

@section('content')
    <div class="row mb-3 align-items-end">
        <div class="col-md-3">
            <a href="{{ route('admin.po.create') }}" class="btn btn-primary btn-block">
                <i class="fas fa-plus"></i> Buat PO Baru
            </a>
        </div>

        {{-- Filter Form --}}
        <div class="col-md-9">
            <form action="{{ route('admin.po.index') }}" method="GET" id="filterPOForm">
                <div class="row g-2">
                    {{-- Search --}}
                    <div class="col-md-5">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control"
                                   placeholder="Cari kode PO atau nama supplier..."
                                   value="{{ request('search') }}">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Filter Produk --}}
                    <div class="col-md-5">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-info text-white">
                                    <i class="fa fa-filter"></i>&nbsp;Produk
                                </span>
                            </div>
                            <select name="filter_produk" class="form-control" onchange="this.form.submit()">
                                <option value="">-- Semua Produk --</option>
                                @foreach($bahanBakus as $bb)
                                    <option value="{{ $bb->nama }}"
                                        {{ request('filter_produk') === $bb->nama ? 'selected' : '' }}>
                                        {{ $bb->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Reset Button --}}
                    <div class="col-md-2">
                        @if(request('search') || request('filter_produk'))
                            <a href="{{ route('admin.po.index') }}" class="btn btn-danger btn-block">
                                <i class="fa fa-times"></i> Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Active Filter Badge --}}
    @if(request('filter_produk'))
    <div class="row mb-2">
        <div class="col-12">
            <div class="alert alert-info alert-dismissible py-2 mb-0" role="alert">
                <i class="fa fa-info-circle"></i>
                Menampilkan PO yang mengandung produk:
                <strong class="badge badge-info ml-1" style="font-size: 0.9em;">
                    {{ request('filter_produk') }}
                </strong>
                <a href="{{ route('admin.po.index', array_merge(request()->except('filter_produk'))) }}"
                   class="close" style="font-size: 1rem; line-height: 1.5;">
                   <span>&times;</span>
                </a>
            </div>
        </div>
    </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar PO</h3>
        </div>
        <div class="card-body p-0">
            @if(session('success'))
                <div class="alert alert-success m-3">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger m-3">
                    <ul class="mb-0">
                        @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <table class="table table-striped text-center">
                <thead>
                    <tr>
                        <th>Kode PO</th>
                        <th>Supplier</th>
                        <th>Produk Dipesan</th>
                        <th>Tanggal PO</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchaseOrders as $po)
                        <tr>
                            <td>{{ $po->kode_po }}</td>
                            <td>
                                <strong>{{ $po->supplier?->nama ?? '-' }}</strong>
                                @if($po->supplier?->kategori)
                                    <br>
                                    @foreach(array_filter(array_map('trim', explode(',', $po->supplier->kategori))) as $kat)
                                        <span class="badge badge-warning" style="font-size:0.7em;">{{ $kat }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td style="max-width:200px;">
                                @forelse($po->details as $d)
                                    <span class="badge badge-secondary mb-1" style="font-size:0.75em;">
                                        {{ $d->bahanBaku?->nama ?? 'Terhapus' }}
                                        <span class="text-white-50">({{ number_format($d->kuantitas_pesan, 0) }})</span>
                                    </span>
                                @empty
                                    <span class="text-muted small">-</span>
                                @endforelse
                            </td>
                            <td>{{ $po->tanggal_po->format('d/m/Y') }}</td>
                            <td>Rp {{ number_format($po->total_harga, 0, ',', '.') }}</td>
                            <td>
                                @php
                                    $statusBadge = ['draft' => 'secondary', 'dikirim' => 'primary', 'selesai' => 'success', 'dibatalkan' => 'danger'];
                                @endphp
                                <span class="badge badge-{{ $statusBadge[$po->status] ?? 'info' }}">{{ strtoupper($po->status) }}</span>
                            </td>
                            <td>
                                <a href="{{ route('admin.po.show', $po->id) }}" class="btn btn-xs btn-info">Detail</a>
                                
                                @php
                                    $waNumber = preg_replace('/[^0-9]/', '', $po->supplier?->nomor ?? '');
                                    if(strlen($waNumber) > 0 && substr($waNumber, 0, 1) == '0') {
                                        $waNumber = '62' . substr($waNumber, 1);
                                    }
                                    
                                    $waText = "Halo " . ($po->supplier?->nama ?? 'Supplier') . ",\n\nBerikut adalah rincian Purchase Order (PO) kami:\nKode PO: " . $po->kode_po . "\nTanggal: " . $po->tanggal_po->format('d/m/Y') . "\n\nBarang yang dipesan:\n";
                                    foreach($po->details as $idx => $detail) {
                                        $waText .= ($idx+1) . ". " . ($detail->bahanBaku?->nama ?? 'Bahan Baku') . " - " . $detail->kuantitas_pesan . " " . ($detail->bahanBaku?->unit?->satuan ?? '') . "\n";
                                    }
                                    $waText .= "\nMohon konfirmasinya. Terima kasih.";
                                    $waUrl = "https://wa.me/" . $waNumber . "?text=" . urlencode($waText);
                                @endphp
                                <a href="{{ $waUrl }}" target="_blank" class="btn btn-xs btn-success"><i class="fab fa-whatsapp"></i> Kirim WA</a>

                                @if($po->status == 'draft')
                                    <a href="{{ route('admin.po.edit', $po->id) }}" class="btn btn-xs btn-warning">Edit</a>
                                    
                                    <form action="{{ route('admin.po.confirm', $po->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success" title="Kirim PO">Kirim</button>
                                    </form>

                                    <form action="{{ route('admin.po.destroy', $po->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus PO ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger" title="Hapus">Hapus</button>
                                    </form>
                                @endif
                                
                                @if($po->status == 'dikirim' && !$po->pembayaran)
                                    <form action="{{ route('admin.po.cancel', $po->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan PO ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-danger">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Tidak ada Purchase Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
