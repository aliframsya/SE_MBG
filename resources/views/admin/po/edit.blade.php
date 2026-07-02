@extends('adminlte::page')

@section('title', 'Edit PO - {{ $po->kode_po }}')

@section('content_header')
    <h1>Edit Purchase Order: <strong>{{ $po->kode_po }}</strong></h1>
@stop

@section('content')
    <div class="card card-warning">
        <form action="{{ route('admin.po.update', $po->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                        </ul>
                    </div>
                @endif
                
                <div class="form-group">
                    <label>Supplier <span class="text-danger">*</span></label>
                    <select name="supplier_id" id="supplier_select" class="form-control" required>
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}"
                                data-kategori="{{ $sup->kategori }}"
                                data-kontak="{{ $sup->kontak }}"
                                data-nomor="{{ $sup->nomor }}"
                                {{ $sup->id == $po->supplier_id ? 'selected' : '' }}>
                                {{ $sup->nama }} ({{ $sup->kode }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Info Box Kategori Supplier --}}
                <div id="supplier-info-box" class="alert alert-info {{ $po->supplier?->kategori ? '' : 'd-none' }} mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <strong><i class="fas fa-info-circle mr-1"></i> Info Supplier:</strong>
                            <span id="info-kontak">{{ $po->supplier?->kontak ?? '-' }}</span> | <span id="info-nomor">{{ $po->supplier?->nomor ?? '-' }}</span>
                        </div>
                    </div>
                    <div class="mt-1">
                        <strong>Kategori Produk:</strong>
                        <span id="info-kategori-badges">
                            @php $kategoris = array_filter(array_map('trim', explode(',', $po->supplier?->kategori ?? ''))); @endphp
                            @forelse($kategoris as $kat)
                                <span class="badge badge-warning mr-1">{{ $kat }}</span>
                            @empty
                                <span class="text-muted">Tidak ada kategori</span>
                            @endforelse
                        </span>
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-filter mr-1"></i> Daftar bahan baku di bawah otomatis disaring sesuai kategori supplier ini.
                        </small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Tanggal PO <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_po" class="form-control" value="{{ $po->tanggal_po->format('Y-m-d') }}" required>
                </div>

                <label class="font-weight-bold">Bahan Baku &amp; Kuantitas <span class="text-danger">*</span></label>
                <div id="po-items-container">
                    @foreach($po->details as $index => $detail)
                        <div class="row mb-2 po-item-row">
                            <div class="col-7">
                                <select name="items[{{ $index }}][bahan_baku_id]" class="form-control form-control-sm bahan-baku-select" required>
                                    <option value="">-- Pilih Bahan Baku --</option>
                                    @foreach($bahanBakus as $b)
                                        <option value="{{ $b->id }}" data-nama="{{ strtolower($b->nama) }}" {{ $b->id == $detail->bahan_baku_id ? 'selected' : '' }}>{{ $b->nama }} ({{ $b->kitchen?->nama ?? '-' }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <input type="number" step="0.01" min="0.01" name="items[{{ $index }}][kuantitas]" class="form-control form-control-sm" value="{{ $detail->kuantitas_pesan }}" required>
                            </div>
                            <div class="col-1">
                                @if($index > 0)
                                    <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.po-item-row').remove()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-xs btn-outline-primary mb-3" onclick="addPoItemField()">
                    <i class="fas fa-plus mr-1"></i> Tambah Bahan
                </button>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i> Update PO</button>
                <a href="{{ route('admin.po.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop

@section('js')
<script>
    let poItemIndex = {{ count($po->details) }};

    // Data bahan baku dari server (dipakai saat tambah baris baru via JS)
    const allBahanBakuOptions = [
        @foreach($bahanBakus as $b)
        { id: {{ $b->id }}, nama: "{{ addslashes($b->nama) }}", nameLower: "{{ strtolower(addslashes($b->nama)) }}", dapur: "{{ addslashes($b->kitchen?->nama ?? '-') }}" },
        @endforeach
    ];

    function updateSupplierInfoBox() {
        const supplierSelect = document.getElementById('supplier_select');
        const selectedOption = supplierSelect.options[supplierSelect.selectedIndex];
        const infoBox = document.getElementById('supplier-info-box');

        if (!selectedOption || selectedOption.value === '') {
            infoBox.classList.add('d-none');
            return;
        }

        const kategoriStr = selectedOption.getAttribute('data-kategori') || '';
        const kontak = selectedOption.getAttribute('data-kontak') || '-';
        const nomor = selectedOption.getAttribute('data-nomor') || '-';

        document.getElementById('info-kontak').innerText = kontak;
        document.getElementById('info-nomor').innerText = nomor;

        const kategoris = kategoriStr ? kategoriStr.split(',').map(s => s.trim()).filter(s => s) : [];
        const badgesHtml = kategoris.length > 0
            ? kategoris.map(k => `<span class="badge badge-warning mr-1">${k}</span>`).join('')
            : '<span class="text-muted">Tidak ada kategori</span>';
        document.getElementById('info-kategori-badges').innerHTML = badgesHtml;

        infoBox.classList.remove('d-none');
    }

    function filterBahanBakuOptions(resetValues = false) {
        const supplierSelect = document.getElementById('supplier_select');
        const selectedOption = supplierSelect.options[supplierSelect.selectedIndex];
        const kategoriStr = selectedOption ? (selectedOption.getAttribute('data-kategori') || '') : '';
        const allowedKategoris = kategoriStr
            ? kategoriStr.split(',').map(s => s.trim().toLowerCase()).filter(s => s)
            : [];

        document.querySelectorAll('.bahan-baku-select').forEach(select => {
            const currentVal = select.value;
            let valStillValid = false;
            Array.from(select.options).forEach(opt => {
                if (opt.value === '') return; // Skip placeholder
                const optNama = (opt.getAttribute('data-nama') || '').toLowerCase();
                const shouldShow = allowedKategoris.length === 0 || allowedKategoris.includes(optNama);
                opt.style.display = shouldShow ? '' : 'none';
                opt.hidden = !shouldShow;
                opt.disabled = !shouldShow;
                if (shouldShow && opt.value === currentVal) valStillValid = true;
            });
            // Hanya reset jika diminta (saat supplier diganti)
            if (resetValues && !valStillValid && currentVal !== '') select.value = '';
        });
    }

    document.getElementById('supplier_select').addEventListener('change', function() {
        updateSupplierInfoBox();
        filterBahanBakuOptions(true); // reset = true saat supplier diganti
    });

    function buildOptionsHtml(allowedKategoris) {
        return allBahanBakuOptions.map(b => {
            const shouldShow = allowedKategoris.length === 0 || allowedKategoris.includes(b.nameLower);
            const hidden = shouldShow ? '' : 'style="display:none;" hidden disabled';
            return `<option value="${b.id}" data-nama="${b.nameLower}" ${hidden}>${b.nama} (${b.dapur})</option>`;
        }).join('');
    }

    function addPoItemField() {
        const supplierSelect = document.getElementById('supplier_select');
        const selectedOption = supplierSelect.options[supplierSelect.selectedIndex];
        const kategoriStr = selectedOption ? (selectedOption.getAttribute('data-kategori') || '') : '';
        const allowedKategoris = kategoriStr
            ? kategoriStr.split(',').map(s => s.trim().toLowerCase()).filter(s => s)
            : [];

        const container = document.getElementById('po-items-container');
        const row = document.createElement('div');
        row.className = 'row mb-2 po-item-row';
        row.innerHTML = `
            <div class="col-7">
                <select name="items[${poItemIndex}][bahan_baku_id]" class="form-control form-control-sm bahan-baku-select" required>
                    <option value="">-- Pilih Bahan Baku --</option>
                    ${buildOptionsHtml(allowedKategoris)}
                </select>
            </div>
            <div class="col-4">
                <input type="number" step="0.01" min="0.01" name="items[${poItemIndex}][kuantitas]" class="form-control form-control-sm" placeholder="Qty" required>
            </div>
            <div class="col-1">
                <button type="button" class="btn btn-sm btn-danger" onclick="this.closest('.po-item-row').remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        container.appendChild(row);
        poItemIndex++;
    }

    // Inisialisasi awal — jangan reset nilai yang sudah tersimpan
    filterBahanBakuOptions(false);
</script>
@stop
