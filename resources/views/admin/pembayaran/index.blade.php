@extends('adminlte::page')

@section('title', 'Daftar Pembayaran')

@section('content_header')
    <h1>Daftar Pembayaran</h1>
@stop

@section('content')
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
    <div class="card card-outline card-success">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan Pembayaran</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.pembayaran.index') }}" id="filterForm">
                <div class="row align-items-end">
                    <div class="col-md-2 mb-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Dari (PO)</label>
                            <input type="date" name="tanggal_dari" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_dari'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Sampai (Bayar)</label>
                            <input type="date" name="tanggal_sampai" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_sampai'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Status</label>
                            <select name="status" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                <option value="lunas" {{ ($filters['status'] ?? '') == 'lunas' ? 'selected' : '' }}>Lunas</option>
                                <option value="pending" {{ ($filters['status'] ?? '') == 'pending' ? 'selected' : '' }}>Pending</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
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
                    <div class="col-md-2 mb-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Kode PO</label>
                            <input type="text" name="kode_po" class="form-control form-control-sm"
                                   placeholder="Cari PO..." value="{{ $filters['kode_po'] ?? '' }}">
                        </div>
                    </div>
                    
                    <div class="col-md-12 text-right">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary btn-sm">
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
                Daftar Pembayaran
                <span class="badge badge-success ml-2">{{ $pembayarans->count() }} data</span>
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.pembayaran.create') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Buat Pembayaran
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
                        <th>Tanggal Dari</th>
                        <th>Tanggal Sampai</th>
                        <th>Metode</th>
                        <th>Jumlah (Rp)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembayarans as $i => $pem)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><strong>{{ $pem->purchaseOrder->kode_po }}</strong></td>
                            <td>{{ $pem->purchaseOrder->supplier?->nama ?? '-' }}</td>
                            <td>{{ $pem->purchaseOrder->tanggal_po->format('d/m/Y') }}</td>
                            <td>{{ $pem->tanggal_bayar->format('d/m/Y') }}</td>
                            <td>{{ $pem->metode_bayar }}</td>
                            <td>Rp {{ number_format($pem->jumlah_bayar, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge badge-{{ $pem->status_bayar == 'lunas' ? 'success' : 'warning' }}">
                                    {{ strtoupper($pem->status_bayar) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.pembayaran.show', $pem->id) }}" class="btn btn-xs btn-info">Detail</a>
                                @if($pem->status_bayar == 'pending')
                                    <a href="{{ route('admin.pembayaran.edit', $pem->id) }}" class="btn btn-xs btn-warning">Edit</a>

                                    <form action="{{ route('admin.pembayaran.konfirmasi', $pem->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-success">Konfirmasi Lunas</button>
                                    </form>

                                    <form action="{{ route('admin.pembayaran.destroy', $pem->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus Pembayaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted py-3">Tidak ada data pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pembayarans->count() > 0)
        <div class="card-footer text-muted small">
            Total: <strong>Rp {{ number_format($pembayarans->sum('jumlah_bayar'), 0, ',', '.') }}</strong>
            &nbsp;|&nbsp; Lunas: <strong>{{ $pembayarans->where('status_bayar', 'lunas')->count() }}</strong>
            &nbsp;|&nbsp; Pending: <strong>{{ $pembayarans->where('status_bayar', 'pending')->count() }}</strong>
        </div>
        @endif
    </div>
@stop

@push('js')
<script>
    document.getElementById('btnExportPdf').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const params = new URLSearchParams(new FormData(form)).toString();
        window.open('{{ route("admin.pembayaran.export-pdf") }}?' + params, '_blank');
    });
</script>
@endpush
