@extends('adminlte::page')

@section('title', 'Detail PO - {{ $po->kode_po }}')

@section('content_header')
    <h1>Detail Purchase Order: <strong>{{ $po->kode_po }}</strong></h1>
@stop

@section('content')
    <div class="row">
        {{-- Informasi PO --}}
        <div class="col-md-6">
            <div class="card card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-file-alt mr-1"></i> Informasi PO</h3></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <th style="width:40%">Kode PO</th>
                            <td><span class="badge badge-info" style="font-size:0.95em;">{{ $po->kode_po }}</span></td>
                        </tr>
                        <tr>
                            <th>Tanggal PO</th>
                            <td>{{ $po->tanggal_po->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>
                                @php $statusBadge = ['draft'=>'secondary','dikirim'=>'primary','selesai'=>'success','dibatalkan'=>'danger']; @endphp
                                <span class="badge badge-{{ $statusBadge[$po->status] ?? 'info' }}">{{ strtoupper($po->status) }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Total Harga</th>
                            <td><strong class="text-success">Rp {{ number_format($po->total_harga, 0, ',', '.') }}</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        {{-- Informasi Supplier --}}
        <div class="col-md-6">
            <div class="card card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-truck mr-1"></i> Informasi Supplier</h3></div>
                <div class="card-body">
                    @if($po->supplier)
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th style="width:40%">Kode</th>
                                <td><span class="badge badge-primary">{{ $po->supplier->kode }}</span></td>
                            </tr>
                            <tr>
                                <th>Nama Supplier</th>
                                <td><strong>{{ $po->supplier->nama }}</strong></td>
                            </tr>
                            <tr>
                                <th>Kontak Person</th>
                                <td>{{ $po->supplier->kontak ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Nomor</th>
                                <td>{{ $po->supplier->nomor ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Alamat</th>
                                <td>{{ $po->supplier->alamat ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Kategori Produk</th>
                                <td>
                                    @php
                                        $kategoris = array_filter(array_map('trim', explode(',', $po->supplier->kategori ?? '')));
                                    @endphp
                                    @forelse($kategoris as $kat)
                                        <span class="badge badge-warning mb-1">{{ $kat }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </td>
                            </tr>
                            <tr>
                                <th>Dapur Terkait</th>
                                <td>
                                    @forelse($po->supplier->kitchens as $kitchen)
                                        <span class="badge badge-info mb-1">{{ $kitchen->nama }}</span>
                                    @empty
                                        <span class="text-muted">-</span>
                                    @endforelse
                                </td>
                            </tr>
                        </table>
                    @else
                        <p class="text-muted"><i>Supplier telah dihapus dari sistem.</i></p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Pembayaran & Penerimaan --}}
    <div class="row">
        <div class="col-md-6">
            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-money-bill mr-1"></i> Pembayaran</h3></div>
                <div class="card-body">
                    @if($po->pembayaran)
                        <p><strong>Status:</strong> <span class="badge badge-success">{{ strtoupper($po->pembayaran->status_bayar) }}</span></p>
                        <p><strong>Tanggal Bayar:</strong> {{ $po->pembayaran->tanggal_bayar }}</p>
                        <p><strong>Jumlah:</strong> Rp {{ number_format($po->pembayaran->jumlah_bayar, 0, ',', '.') }}</p>
                        <p><strong>Metode:</strong> {{ $po->pembayaran->metode_bayar }}</p>
                    @else
                        <span class="badge badge-warning">Belum Ada Pembayaran</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-boxes mr-1"></i> Penerimaan Barang (QC)</h3></div>
                <div class="card-body">
                    @if($po->penerimaan)
                        <span class="badge badge-success">DITERIMA</span>
                        <p class="mt-2"><strong>Kondisi:</strong> {{ $po->penerimaan->kondisi_bahan }}</p>
                    @else
                        <span class="badge badge-warning">Belum Diterima</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Detail Bahan Baku --}}
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list mr-1"></i> Daftar Produk/Bahan Baku yang Dipesan</h3>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Bahan Baku</th>
                        <th>Qty Pesan</th>
                        <th>Satuan</th>
                        <th>Qty Diterima</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->details as $idx => $d)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $d->bahanBaku?->nama ?? '<em class="text-danger">Bahan Baku Terhapus</em>' }}</strong>
                                @if($d->bahanBaku?->kode)
                                    <br><small class="text-muted">{{ $d->bahanBaku->kode }}</small>
                                @endif
                            </td>
                            <td>{{ number_format($d->kuantitas_pesan, 2) }}</td>
                            <td>{{ $d->bahanBaku?->unit?->nama ?? '-' }}</td>
                            <td>
                                @if($d->kuantitas_diterima > 0)
                                    <span class="text-success">{{ number_format($d->kuantitas_diterima, 2) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                            <td><strong>Rp {{ number_format($d->kuantitas_pesan * $d->harga_satuan, 0, ',', '.') }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="thead-light">
                    <tr>
                        <td colspan="6" class="text-right"><strong>Total Harga</strong></td>
                        <td><strong class="text-success">Rp {{ number_format($po->total_harga, 0, ',', '.') }}</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer">
            <a href="{{ route('admin.po.index') }}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Kembali</a>
            @if($po->status == 'draft')
                <a href="{{ route('admin.po.edit', $po->id) }}" class="btn btn-warning ml-2"><i class="fas fa-edit mr-1"></i> Edit PO</a>
            @endif
        </div>
    </div>
@stop
