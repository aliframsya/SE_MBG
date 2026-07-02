@extends('adminlte::page')

@section('title', 'Purchase Order (PO)')

@section('content_header')
    <h1>Daftar Purchase Order</h1>
@stop

@section('content')
    {{-- Alert --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Filter Card --}}
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan PO</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.po.index') }}" id="filterForm">
                <div class="row align-items-end">
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Dari</label>
                            <input type="date" name="tanggal_dari" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_dari'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Sampai</label>
                            <input type="date" name="tanggal_sampai" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_sampai'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Status</label>
                            <select name="status" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                <option value="draft" {{ ($filters['status'] ?? '') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="dikirim" {{ ($filters['status'] ?? '') == 'dikirim' ? 'selected' : '' }}>Dikirim</option>
                                <option value="selesai" {{ ($filters['status'] ?? '') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="dibatalkan" {{ ($filters['status'] ?? '') == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Supplier</label>
                            <select name="supplier_id" class="form-control form-control-sm select2">
                                <option value="">-- Semua Supplier --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" {{ ($filters['supplier_id'] ?? '') == $sup->id ? 'selected' : '' }}>{{ $sup->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Kode PO</label>
                            <input type="text" name="kode_po" class="form-control form-control-sm"
                                   placeholder="Cari PO..." value="{{ $filters['kode_po'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-12 text-right mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="{{ route('admin.po.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-times"></i> Reset
                        </a>
                        <button type="button" class="btn btn-danger btn-sm ml-2" id="btnExportPdf">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Daftar PO
                <span class="badge badge-primary ml-2">{{ $purchaseOrders->count() }} data</span>
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.po.create') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Buat PO Baru
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped text-center">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode PO</th>
                        <th>Supplier</th>
                        <th>Tanggal PO</th>
                        <th>Tanggal Pengiriman</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchaseOrders as $i => $po)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><strong>{{ $po->kode_po }}</strong></td>
                            <td>{{ $po->supplier?->nama ?? '-' }}</td>
                            <td>{{ $po->tanggal_po->format('d/m/Y') }}</td>
                            <td>{{ $po->tanggal_pengiriman ? $po->tanggal_pengiriman->format('d/m/Y') : '-' }}</td>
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
                                        $waText .= ($idx+1) . ". " . $detail->bahanBaku->nama . " - " . $detail->kuantitas_pesan . " " . ($detail->bahanBaku->unit->nama ?? '') . "\n";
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
                        <tr><td colspan="8" class="text-muted py-3">Tidak ada Purchase Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($purchaseOrders->count() > 0)
        <div class="card-footer text-muted small">
            Total nilai: <strong>Rp {{ number_format($purchaseOrders->sum('total_harga'), 0, ',', '.') }}</strong>
        </div>
        @endif
    </div>
@stop

@push('js')
<script>
    document.getElementById('btnExportPdf').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const params = new URLSearchParams(new FormData(form)).toString();
        window.open('{{ route("admin.po.export-pdf") }}?' + params, '_blank');
    });
</script>
@endpush
