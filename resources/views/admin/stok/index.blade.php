@extends('adminlte::page')

@section('title', 'Stok Gudang')

@section('content_header')
    <h1>Stok Gudang (FIFO)</h1>
@stop

@section('content')
    {{-- Alert Notifikasi --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
        </div>
    @endif
    @if(session('stok_kritis'))
        <div class="alert alert-warning alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong>{{ session('stok_kritis') }}</strong>
        </div>
    @endif
    @if(session('stok_habis'))
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <strong>{{ session('stok_habis') }}</strong>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <ul class="mb-0">
                @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    {{-- Peringatan Stok Kritis --}}
    @if($stokKritis->count() > 0)
        <div class="alert alert-danger">
            <h5><i class="icon fas fa-exclamation-triangle"></i> Stok Kritis!</h5>
            <p class="mb-1">Lot FIFO berikut tersisa ≤ 50 unit dan perlu segera dipesan ulang:</p>
            <ul class="mb-0">
                @foreach($stokKritis as $lot)
                    <li><strong>{{ $lot->bahanBaku?->nama ?? '-' }}</strong> — tersisa <strong>{{ (float) $lot->kuantitas }}</strong> unit</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter Card --}}
    <div class="card card-outline card-warning">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filter Laporan Stok Gudang</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
            </div>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.stok.index') }}" id="filterForm">
                <div class="row align-items-end">
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Masuk Dari</label>
                            <input type="date" name="tanggal_dari" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_dari'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Tanggal Masuk Sampai</label>
                            <input type="date" name="tanggal_sampai" class="form-control form-control-sm"
                                   value="{{ $filters['tanggal_sampai'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Status Stok</label>
                            <select name="status_stok" class="form-control form-control-sm">
                                <option value="">-- Semua --</option>
                                <option value="aman" {{ ($filters['status_stok'] ?? '') == 'aman' ? 'selected' : '' }}>Aman (&gt;50)</option>
                                <option value="kritis" {{ ($filters['status_stok'] ?? '') == 'kritis' ? 'selected' : '' }}>Kritis (1-50)</option>
                                <option value="habis" {{ ($filters['status_stok'] ?? '') == 'habis' ? 'selected' : '' }}>Habis (≤0)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control form-control-sm"
                                   placeholder="Gudang Utama..." value="{{ $filters['lokasi'] ?? '' }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="{{ route('admin.stok.index') }}" class="btn btn-secondary btn-sm">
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

    <div class="row">
        {{-- Form Keluarkan Bahan --}}
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title">Keluarkan Bahan (Metode FIFO)</h3></div>
                <div class="card-body">
                    <form action="{{ route('admin.stok.keluarkan') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Filter berdasarkan Supplier (Opsional)</label>
                            <select id="supplier_filter_keluarkan" class="form-control supplier-filter" data-target="bahan_baku_keluarkan">
                                <option value="">-- Semua Supplier --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" data-kategori="{{ $sup->kategori }}">{{ $sup->nama }} ({{ $sup->kode }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bahan Baku</label>
                            <select name="bahan_baku_id" id="bahan_baku_keluarkan" class="form-control" required>
                                <option value="">-- Pilih Bahan --</option>
                                @foreach($bahanBakus as $b)
                                    <option value="{{ $b->id }}" data-nama="{{ $b->nama }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Jumlah Dikeluarkan</label>
                            <input type="number" step="0.1" name="jumlah" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Proses Pengeluaran</button>
                    </form>
                </div>
            </div>
        </div>
        {{-- Rekonsiliasi FIFO --}}
        <div class="col-md-6">
            <div class="card card-warning">
                <div class="card-header"><h3 class="card-title">Rekonsiliasi FIFO</h3></div>
                <div class="card-body">
                    <form action="{{ route('admin.stok.rekonsiliasi') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Filter berdasarkan Supplier (Opsional)</label>
                            <select id="supplier_filter_rekonsiliasi" class="form-control supplier-filter" data-target="bahan_baku_rekonsiliasi">
                                <option value="">-- Semua Supplier --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" data-kategori="{{ $sup->kategori }}">{{ $sup->nama }} ({{ $sup->kode }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bahan Baku</label>
                            <select name="bahan_baku_id" id="bahan_baku_rekonsiliasi" class="form-control" required>
                                <option value="">-- Pilih Bahan --</option>
                                @foreach($bahanBakus as $b)
                                    <option value="{{ $b->id }}" data-nama="{{ $b->nama }}">{{ $b->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="text-muted small">Fitur ini akan menghapus semua catatan stok kosong dan mengatur ulang lot stok yang bermasalah.</p>
                        <button type="submit" class="btn btn-warning">Jalankan Rekonsiliasi</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Lot Stok --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Daftar Lot Stok di Gudang (FIFO)
                <span class="badge badge-warning ml-2">{{ $stokGudangs->count() }} lot</span>
            </h3>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped text-center">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Metode FIFO (Lot)</th>
                        <th>Bahan Baku</th>
                        <th>Kuantitas Tersisa</th>
                        <th>Tanggal Masuk</th>
                        <th>Lokasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stokGudangs as $i => $stok)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $stok->metode_fifo }}</td>
                            <td>{{ $stok->bahanBaku?->nama ?? '-' }}</td>
                            <td>
                                @if($stok->kuantitas <= 0)
                                    <button class="btn btn-sm btn-danger btn-mutasi" data-id="{{ $stok->bahan_baku_id }}">Habis ({{ (float) $stok->kuantitas }})</button>
                                @elseif($stok->kuantitas <= 50)
                                    <button class="btn btn-sm btn-warning btn-mutasi" data-id="{{ $stok->bahan_baku_id }}">{{ (float) $stok->kuantitas }} ⚠️</button>
                                @else
                                    <button class="btn btn-sm btn-success btn-mutasi" data-id="{{ $stok->bahan_baku_id }}">{{ (float) $stok->kuantitas }}</button>
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($stok->tanggal_masuk)->format('d/m/Y') }}</td>
                            <td>{{ $stok->lokasi_gudang ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted py-3">Gudang kosong atau tidak ada data sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($stokGudangs->count() > 0)
        <div class="card-footer text-muted small">
            Aman: <strong>{{ $stokGudangs->filter(fn($s) => $s->kuantitas > 50)->count() }}</strong>
            &nbsp;|&nbsp; Kritis: <strong>{{ $stokGudangs->filter(fn($s) => $s->kuantitas > 0 && $s->kuantitas <= 50)->count() }}</strong>
            &nbsp;|&nbsp; Habis: <strong>{{ $stokGudangs->filter(fn($s) => $s->kuantitas <= 0)->count() }}</strong>
        </div>
        @endif
    </div>

    {{-- Modal Riwayat Mutasi --}}
    <div class="modal fade" id="mutasiModal" tabindex="-1" role="dialog" aria-labelledby="mutasiModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary">
                    <h5 class="modal-title" id="mutasiModalLabel">Riwayat Mutasi Stok (Buku Besar)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <h6 class="font-weight-bold" id="mutasiBahanBakuName">Loading...</h6>
                    <small class="text-muted"><i class="fas fa-info-circle"></i> Menampilkan riwayat mutasi keseluruhan (gabungan dari semua lot) untuk bahan baku ini.</small>
                    <div class="table-responsive mt-3">
                        <table class="table table-bordered table-striped text-center text-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="mutasiTableBody">
                                <tr>
                                    <td colspan="4">Loading data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // PDF Export
        document.getElementById('btnExportPdf').addEventListener('click', function () {
            const form = document.getElementById('filterForm');
            const params = new URLSearchParams(new FormData(form)).toString();
            window.open('{{ route("admin.stok.export-pdf") }}?' + params, '_blank');
        });

        // Filter Bahan Baku berdasarkan Supplier
        document.querySelectorAll('.supplier-filter').forEach(filter => {
            filter.addEventListener('change', function() {
                const targetId = this.dataset.target;
                const targetSelect = document.getElementById(targetId);
                const selectedOption = this.options[this.selectedIndex];
                const kategoriStr = selectedOption ? selectedOption.getAttribute('data-kategori') : '';
                const allowedKategoris = kategoriStr ? kategoriStr.split(',').map(s => s.trim().toLowerCase()) : [];

                const currentVal = targetSelect.value;
                let valStillValid = false;

                Array.from(targetSelect.options).forEach(opt => {
                    if (opt.value === '') return;
                    const optNama = opt.getAttribute('data-nama');
                    if (!optNama) return;

                    const optNamaLower = optNama.trim().toLowerCase();
                    let isKategoriMatch = allowedKategoris.length === 0 || allowedKategoris.includes(optNamaLower);

                    if (selectedOption.value === '' || isKategoriMatch) {
                        opt.style.display = '';
                        opt.hidden = false;
                        opt.disabled = false;
                        if (opt.value === currentVal) valStillValid = true;
                    } else {
                        opt.style.display = 'none';
                        opt.hidden = true;
                        opt.disabled = true;
                    }
                });

                if (!valStillValid && currentVal !== '') targetSelect.value = '';
            });
        });

        // AJAX Fetch Mutasi Stok when badge clicked
        document.querySelectorAll('.btn-mutasi').forEach(btn => {
            btn.addEventListener('click', function() {
                const bahanBakuId = this.getAttribute('data-id');
                const modal = $('#mutasiModal');
                const tbody = document.getElementById('mutasiTableBody');
                const title = document.getElementById('mutasiBahanBakuName');
                
                title.innerText = 'Loading...';
                tbody.innerHTML = '<tr><td colspan="4">Loading data...</td></tr>';
                modal.modal('show');

                fetch(`/dashboard/admin/stok/mutasi/${bahanBakuId}`)
                    .then(response => response.json())
                    .then(data => {
                        title.innerText = `Bahan Baku: ${data.bahan_baku}`;
                        tbody.innerHTML = '';
                        
                        if (data.mutasi.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="4" class="text-muted">Belum ada riwayat mutasi untuk bahan baku ini.</td></tr>';
                            return;
                        }

                        data.mutasi.forEach(item => {
                            const date = new Date(item.tanggal).toLocaleString('id-ID');
                            const badgeClass = item.jenis === 'masuk' ? 'badge-success' : 'badge-danger';
                            const jenisText = item.jenis === 'masuk' ? 'MASUK' : 'KELUAR';
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${date}</td>
                                <td><span class="badge ${badgeClass}">${jenisText}</span></td>
                                <td><strong>${item.jumlah}</strong></td>
                                <td>${item.keterangan || '-'}</td>
                            `;
                            tbody.appendChild(tr);
                        });
                    })
                    .catch(err => {
                        console.error('Error fetching mutasi:', err);
                        tbody.innerHTML = '<tr><td colspan="4" class="text-danger">Terjadi kesalahan memuat data.</td></tr>';
                    });
            });
        });
    });
</script>
@endpush
