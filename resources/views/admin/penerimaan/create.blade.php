@extends('adminlte::page')

@section('title', 'Terima Barang')

@section('content_header')
    <h1>Proses Penerimaan Barang (QC)</h1>
@stop

@section('content')
    <div class="card card-primary">
        <form action="{{ route('admin.penerimaan.store') }}" method="POST">
            @csrf
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                        </ul>
                    </div>
                @endif
                
                <div class="form-group">
                    <label>Pilih Purchase Order</label>
                    <select name="po_id" id="po_id" class="form-control select2" required>
                        <option value="">-- Pilih PO (Status: Dikirim) --</option>
                        @if($po)
                            <option value="{{ $po->id }}" 
                                data-supplier="{{ $po->supplier?->nama ?? '-' }}" 
                                data-items="{{ json_encode($po->details->map(fn($d) => ['nama' => $d->bahanBaku->nama, 'qty' => $d->kuantitas_pesan, 'unit' => $d->bahanBaku->unit->nama ?? ''])) }}"
                                selected>
                                {{ $po->kode_po }} (Supplier: {{ $po->supplier?->nama ?? '-' }}) - Rp {{ number_format($po->total_harga, 0, ',', '.') }}
                            </option>
                        @endif
                        @foreach($pendingPOs as $p)
                            @if(!$po || $p->id !== $po->id)
                                <option value="{{ $p->id }}"
                                    data-supplier="{{ $p->supplier?->nama ?? '-' }}" 
                                    data-items="{{ json_encode($p->details->map(fn($d) => ['nama' => $d->bahanBaku->nama, 'qty' => $d->kuantitas_pesan, 'unit' => $d->bahanBaku->unit->nama ?? ''])) }}">
                                    {{ $p->kode_po }} (Supplier: {{ $p->supplier?->nama ?? '-' }}) - Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Container for PO Details --}}
                <div id="po-details-container" class="alert alert-info" style="display:none;">
                    <strong>Supplier:</strong> <span id="detail-supplier"></span><br>
                    <strong>Daftar Barang:</strong>
                    <ul id="detail-items" class="mb-0"></ul>
                </div>

                <div class="form-group">
                    <label>Tanggal Terima</label>
                    <input type="date" name="tanggal_terima" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>

                <div class="form-group">
                    <label>Kondisi Bahan (Catatan QC)</label>
                    <input type="text" name="kondisi_bahan" class="form-control" placeholder="Contoh: Baik, kemasan utuh" required>
                </div>

                <div class="form-group">
                    <label>Total Kuantitas Rijek (Jika Ada)</label>
                    <input type="number" step="0.1" name="kuantitas_rijek" class="form-control" value="0" required>
                    <small class="text-muted">Isi dengan 0 jika tidak ada barang yang rijek/rusak.</small>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Proses & Masukkan Gudang</button>
                <a href="{{ route('admin.penerimaan.index') }}" class="btn btn-default">Batal</a>
            </div>
        </form>
    </div>
@stop

@push('js')
<script>
    function updatePoDetails() {
        const select = document.getElementById('po_id');
        const selected = select.options[select.selectedIndex];
        const container = document.getElementById('po-details-container');
        
        if(selected.value) {
            const supplier = selected.getAttribute('data-supplier');
            let items = [];
            try {
                items = JSON.parse(selected.getAttribute('data-items'));
            } catch(e) {}
            
            document.getElementById('detail-supplier').innerText = supplier;
            const itemsList = document.getElementById('detail-items');
            itemsList.innerHTML = '';
            items.forEach(item => {
                const li = document.createElement('li');
                li.innerText = `${item.nama} - ${item.qty} ${item.unit}`;
                itemsList.appendChild(li);
            });
            
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    }
    
    document.getElementById('po_id').addEventListener('change', updatePoDetails);
    
    // Run on load in case a PO is pre-selected
    updatePoDetails();
</script>
@endpush
