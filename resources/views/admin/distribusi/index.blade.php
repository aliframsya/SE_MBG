@extends('adminlte::page')

@section('title', 'Distribusi Lapangan & Sisa Makanan')

@section('content_header')
    <h1>Distribusi Lapangan &amp; Sisa Makanan (Food Waste)</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Card --}}
    <div class="card card-outline card-danger">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan Distribusi</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('distribusi.index') }}" id="filterForm">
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
                            <label class="small font-weight-bold">Nama Sekolah</label>
                            <input type="text" name="sekolah" class="form-control form-control-sm"
                                   placeholder="Cari sekolah..." value="{{ $filters['sekolah'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Nama Driver</label>
                            <input type="text" name="driver" class="form-control form-control-sm"
                                   placeholder="Cari driver..." value="{{ $filters['driver'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="{{ route('distribusi.index') }}" class="btn btn-secondary btn-sm">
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

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Log Distribusi Makanan
                <span class="badge badge-danger ml-2">{{ $distribusis->count() }} data</span>
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambah">
                    <i class="fas fa-plus"></i> Tambah Log Distribusi
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-striped" id="tabel-distribusi">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Sekolah Tujuan</th>
                        <th>Nama Driver</th>
                        <th>Porsi Dikirim</th>
                        <th>Sisa / Kembali</th>
                        <th>Keterangan Dibuang</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($distribusis as $i => $d)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $d->tanggal->format('Y-m-d') }}</td>
                            <td>{{ $d->nama_sekolah }}</td>
                            <td>{{ $d->nama_driver }}</td>
                            <td>{{ $d->jumlah_porsi_dikirim }} Porsi</td>
                            <td>
                                @if($d->jumlah_sisa_kembali > 0)
                                    <span class="badge badge-danger">{{ $d->jumlah_sisa_kembali }} Sisa</span>
                                @else
                                    <span class="badge badge-success">Habis</span>
                                @endif
                            </td>
                            <td>{{ $d->keterangan_dibuang ?? '-' }}</td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editDistribusi({{ json_encode($d) }})"><i class="fas fa-edit"></i></button>
                                <form action="{{ route('distribusi.destroy', $d->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($distribusis->count() > 0)
        <div class="card-footer text-muted small">
            Total Porsi Dikirim: <strong>{{ number_format($distribusis->sum('jumlah_porsi_dikirim'), 0) }}</strong>
            &nbsp;|&nbsp; Total Sisa / Waste: <strong>{{ number_format($distribusis->sum('jumlah_sisa_kembali'), 0) }}</strong>
        </div>
        @endif
    </div>

    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form action="{{ route('distribusi.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Log Distribusi</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Sekolah Tujuan</label>
                        <input type="text" name="nama_sekolah" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Driver</label>
                        <input type="text" name="nama_driver" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Porsi Dikirim</label>
                        <input type="number" name="jumlah_porsi_dikirim" class="form-control" required min="1">
                    </div>
                    <div class="form-group">
                        <label>Jumlah Sisa / Kembali (Food Waste)</label>
                        <input type="number" name="jumlah_sisa_kembali" class="form-control" value="0" min="0">
                        <small class="text-muted">Isi jika ada porsi yang dikembalikan / tidak dimakan.</small>
                    </div>
                    <div class="form-group">
                        <label>Keterangan Dibuang</label>
                        <textarea name="keterangan_dibuang" class="form-control" rows="2" placeholder="Contoh: 10 porsi basi / tidak ada siswa"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEdit" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form id="formEdit" method="POST" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Log Distribusi</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Sekolah Tujuan</label>
                        <input type="text" name="nama_sekolah" id="edit_nama_sekolah" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Driver</label>
                        <input type="text" name="nama_driver" id="edit_nama_driver" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Porsi Dikirim</label>
                        <input type="number" name="jumlah_porsi_dikirim" id="edit_jumlah_porsi_dikirim" class="form-control" required min="1">
                    </div>
                    <div class="form-group">
                        <label>Jumlah Sisa / Kembali (Food Waste)</label>
                        <input type="number" name="jumlah_sisa_kembali" id="edit_jumlah_sisa_kembali" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label>Keterangan Dibuang</label>
                        <textarea name="keterangan_dibuang" id="edit_keterangan_dibuang" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
@stop

@push('js')
<script>
    function editDistribusi(data) {
        document.getElementById('formEdit').action = '/distribusi/' + data.id;
        document.getElementById('edit_tanggal').value = data.tanggal.substring(0, 10);
        document.getElementById('edit_nama_sekolah').value = data.nama_sekolah;
        document.getElementById('edit_nama_driver').value = data.nama_driver;
        document.getElementById('edit_jumlah_porsi_dikirim').value = data.jumlah_porsi_dikirim;
        document.getElementById('edit_jumlah_sisa_kembali').value = data.jumlah_sisa_kembali;
        document.getElementById('edit_keterangan_dibuang').value = data.keterangan_dibuang;
        $('#modalEdit').modal('show');
    }

    document.getElementById('btnExportPdf').addEventListener('click', function () {
        const form = document.getElementById('filterForm');
        const params = new URLSearchParams(new FormData(form)).toString();
        window.open('{{ route("distribusi.export-pdf") }}?' + params, '_blank');
    });
</script>
@endpush
