@extends('adminlte::page')

@section('title', 'Daftar Penerimaan Barang')

@section('content_header')
    <h1>Daftar Penerimaan Barang (QC)</h1>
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
    <div class="card card-outline card-purple">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan Penerimaan Barang</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.penerimaan.index') }}" id="filterForm">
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
                            <label class="small font-weight-bold">Kondisi Bahan</label>
                            <input type="text" name="kondisi" class="form-control form-control-sm"
                                   placeholder="baik, rusak..." value="{{ $filters['kondisi'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Status Rijek</label>
                            <select name="status_rijek" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                <option value="0" {{ ($filters['status_rijek'] ?? '') === '0' ? 'selected' : '' }}>Aman (0)</option>
                                <option value="1" {{ ($filters['status_rijek'] ?? '') === '1' ? 'selected' : '' }}>Ada Rijek</option>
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
                    <div class="col-md-12 text-right mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="{{ route('admin.penerimaan.index') }}" class="btn btn-secondary btn-sm">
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
                Daftar Penerimaan
                <span class="badge badge-info ml-2">{{ $penerimaans->count() }} data</span>
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.penerimaan.create') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Terima Barang Baru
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
                        <th>Tanggal Diterima</th>
                        <th>Kondisi</th>
                        <th>Qty Rijek</th>
                        <th>Status QC</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penerimaans as $i => $pen)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td><strong>{{ $pen->purchaseOrder->kode_po }}</strong></td>
                            <td>{{ $pen->purchaseOrder->supplier?->nama ?? '-' }}</td>
                            <td>{{ $pen->purchaseOrder->tanggal_po->format('d/m/Y') }}</td>
                            <td>{{ $pen->tanggal_terima->format('d/m/Y') }}</td>
                            <td>{{ $pen->kondisi_bahan }}</td>
                            <td>{{ $pen->kuantitas_rijek }}</td>
                            <td>
                                @if($pen->status_rijek)
                                    <span class="badge badge-danger">Ada Rijek ({{ $pen->kuantitas_rijek }})</span>
                                @else
                                    <span class="badge badge-success">Aman (0)</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.penerimaan.show', $pen->id) }}" class="btn btn-xs btn-info">Detail</a>
                                <a href="{{ route('admin.penerimaan.edit', $pen->id) }}" class="btn btn-xs btn-warning">Edit</a>
                                <form action="{{ route('admin.penerimaan.destroy', $pen->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus Data Penerimaan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-muted py-3">Belum ada data penerimaan barang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($penerimaans->count() > 0)
        <div class="card-footer text-muted small">
            Total: <strong>{{ $penerimaans->count() }}</strong> penerimaan
            &nbsp;|&nbsp; Ada Rijek: <strong>{{ $penerimaans->where('status_rijek', true)->count() }}</strong>
            &nbsp;|&nbsp; Aman: <strong>{{ $penerimaans->where('status_rijek', false)->count() }}</strong>
        </div>
        @endif
    </div>
@stop

@push('js')
<script>
    document.getElementById('btnExportPdf').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const params = new URLSearchParams(new FormData(form)).toString();
        window.open('{{ route("admin.penerimaan.export-pdf") }}?' + params, '_blank');
    });
</script>
@endpush
