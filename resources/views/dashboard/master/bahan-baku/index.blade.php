@extends('adminlte::page')

@section('title', 'Bahan Baku')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/notification-pop-up.css') }}">
@endsection

@section('content_header')
    <h1>Data Bahan Baku Masakan</h1>
@endsection

@section('content')

    <div class="row mb-3 align-items-center">
        <div class="col-md-3 mb-3 mb-md-0">
            @can('master.bahan-baku.create')
                <x-button-add idTarget="#modalAddMaterials" text="Tambah Bahan Baku" />
            @endcan
        </div>

        <div class="col-md-9">
            <div class="d-flex flex-column flex-md-row justify-content-md-end align-items-md-center">
                <form action="{{ route('dashboard.master.bahan-baku.index') }}" method="GET" class="mr-3" style="max-width: 320px;">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control mb-2 mb-md-0 mr-md-1" placeholder="Cari nama atau kode..." value="{{ request('search') }}">
                        <button class="btn btn-primary" type="submit">
                            <i class="fa fa-search"></i>
                        </button>
                        @if(request('search'))
                            <a href="{{ route('dashboard.master.bahan-baku.index') }}" class="btn btn-danger ml-1">
                                <i class="fa fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-notification-pop-up />

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th>Kode</th>
                            <th>Nama Bahan</th>
                            <th>Harga Satuan</th>
                            <th>Stok</th>
                            @canany(['master.bahan-baku.update', 'master.bahan-baku.delete'])
                                <th width="15%">Aksi</th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $index => $item)
                            <tr>
                                <td>{{ $items->firstItem() + $index }}</td>
                                <td>{{ $item->kode }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>Rp {{ number_format($item->harga ?? 0, 0, ',', '.') }}</td>
                                <td>{{ $item->qty ?? 0 }}</td>
                                @canany(['master.bahan-baku.update', 'master.bahan-baku.delete'])
                                    <td>
                                        @can('master.bahan-baku.update')
                                            <button type="button" class="btn btn-warning btn-sm btnEditMaterials"
                                                data-id="{{ $item->id }}"
                                                data-kode="{{ $item->kode }}"
                                                data-nama="{{ $item->nama }}"
                                                data-harga="{{ $item->harga ?? 0 }}"
                                                data-stok="{{ $item->qty ?? 0 }}"
                                                data-toggle="modal" data-target="#modalEditMaterials">
                                                Edit
                                            </button>
                                        @endcan

                                        @can('master.bahan-baku.delete')
                                            <x-button-delete idTarget="#modalDeleteMaterials" formId="formDeleteMaterials"
                                                action="{{ route('dashboard.master.bahan-baku.destroy', $item->id) }}" text="Hapus" />
                                        @endcan
                                    </td>
                                @endcanany
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Belum ada data bahan baku</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <form method="GET" class="mb-0">
                    <input type="hidden" name="search" value="{{ request('search') }}">

                    <div class="input-group input-group-sm">
                        <span class="input-group-text">Tampilkan</span>
                        <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()" style="max-width: 90px">
                            @foreach([10,25,50,100] as $size)
                                <option value="{{ $size }}" {{ request('per_page', 10) == $size ? 'selected' : '' }}>
                                    {{ $size }}
                                </option>
                            @endforeach
                        </select>
                        <span class="input-group-text">data</span>
                    </div>
                </form>
                <div class="mt-3 d-flex justify-content-end">
                    {{ $items->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL ADD MATERIALS --}}
    <x-modal-form id="modalAddMaterials" title="Tambah Bahan Baku"
        action="{{ route('dashboard.master.bahan-baku.store') }}" submitText="Simpan">
        <div class="form-group">
            <label>Kode</label>
            <input id="kode_bahan" type="text" class="form-control" name="kode" value="{{ $nextKode }}" readonly required>
        </div>
        <div class="form-group mt-2">
            <label>Nama Bahan</label>
            <input type="text" placeholder="Contoh: Bawang Merah" class="form-control" name="nama" required>
        </div>
        <div class="form-group mt-2">
            <label>Harga Satuan (Rp)</label>
            <input type="number" min="0" step="100" value="0" class="form-control" name="harga">
        </div>
        <div class="form-group mt-2">
            <label>Stok Awal</label>
            <input type="number" min="0" value="0" class="form-control" name="total_stok">
        </div>
    </x-modal-form>

    {{-- MODAL EDIT --}}
    <x-modal-form id="modalEditMaterials" title="Edit Bahan Baku" action="" submitText="Update">
        @method('PUT')

        <div class="form-group">
            <label>Kode</label>
            <input id="editKodeBahan" type="text" class="form-control" name="kode" readonly required>
        </div>
        <div class="form-group mt-2">
            <label>Nama Bahan</label>
            <input id="editBahan" type="text" placeholder="Contoh: Bawang Merah" class="form-control" name="nama" required>
        </div>
        <div class="form-group mt-2">
            <label>Harga Satuan (Rp)</label>
            <input id="editHarga" type="number" min="0" step="100" class="form-control" name="harga">
        </div>
        <div class="form-group mt-2">
            <label>Stok</label>
            <input id="editStok" type="number" min="0" class="form-control" name="total_stok">
        </div>
    </x-modal-form>

    {{-- MODAL DELETE --}}
    <x-modal-delete id="modalDeleteMaterials" formId="formDeleteMaterials" title="Konfirmasi Hapus"
        message="Apakah Anda yakin ingin menghapus data ini?" confirmText="Hapus" />
@endsection

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btnEditMaterials').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const urlUpdate = "{{ route('dashboard.master.bahan-baku.index') }}/" + id;
                    document.querySelector('#modalEditMaterials form').action = urlUpdate;

                    document.getElementById('editKodeBahan').value = this.dataset.kode || '';
                    document.getElementById('editBahan').value = this.dataset.nama || '';
                    document.getElementById('editHarga').value = this.dataset.harga || 0;
                    document.getElementById('editStok').value = this.dataset.stok || 0;
                });
            });
        });
    </script>
@endpush
