<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembayaran</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; background: #fff; }
        .header { background: #2d6a4f; color: #fff; padding: 16px 24px; margin-bottom: 18px; }
        .header h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .header p { font-size: 11px; margin-top: 4px; opacity: 0.85; }
        .meta { padding: 0 24px 12px 24px; }
        .meta p { font-size: 10px; color: #555; margin-bottom: 2px; }
        .filter-info { background: #e8f5e9; border-left: 4px solid #2d6a4f; padding: 8px 16px; margin: 0 24px 14px 24px; font-size: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #2d6a4f; color: #fff; }
        thead th { padding: 8px 10px; text-align: left; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
        tbody tr:nth-child(even) { background: #f0faf5; }
        tbody tr:nth-child(odd) { background: #ffffff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .badge-lunas { background: #c6f6d5; color: #276749; }
        .badge-pending { background: #fefcbf; color: #744210; }
        .summary { margin: 16px 24px 0 24px; padding: 12px 16px; background: #e8f5e9; border-radius: 6px; }
        .summary td { padding: 3px 16px 3px 0; font-size: 10px; }
        .summary .label { color: #666; }
        .summary .value { font-weight: bold; color: #2d6a4f; }
        .footer { margin-top: 24px; padding: 10px 24px; text-align: right; font-size: 9px; color: #999; border-top: 1px solid #e2e8f0; }
        .table-wrapper { padding: 0 24px; }
        .no-data { text-align: center; padding: 24px; color: #aaa; font-style: italic; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>💳 Laporan Pembayaran</h1>
        <p>MBG &mdash; Sistem Manajemen Bahan Baku &amp; Distribusi</p>
    </div>

    <div class="meta">
        <p><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        <p><strong>Total Data:</strong> {{ $pembayarans->count() }} Pembayaran</p>
    </div>

    @if($filters['tanggal_dari'] || $filters['tanggal_sampai'] || $filters['status'] || $filters['supplier_id'] || $filters['kode_po'])
    <div class="filter-info">
        <strong>Filter Aktif:</strong>
        @if($filters['tanggal_dari']) &nbsp; Dari: <strong>{{ \Carbon\Carbon::parse($filters['tanggal_dari'])->format('d/m/Y') }}</strong> @endif
        @if($filters['tanggal_sampai']) &nbsp; Sampai: <strong>{{ \Carbon\Carbon::parse($filters['tanggal_sampai'])->format('d/m/Y') }}</strong> @endif
        @if($filters['status']) &nbsp; Status: <strong>{{ strtoupper($filters['status']) }}</strong> @endif
        @if($filters['supplier_id']) &nbsp; Supplier: <strong>{{ $supplier_name }}</strong> @endif
        @if($filters['kode_po']) &nbsp; Kode PO: <strong>{{ $filters['kode_po'] }}</strong> @endif
    </div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:14%">Kode PO</th>
                    <th style="width:17%">Supplier</th>
                    <th style="width:12%">Tanggal Dari</th>
                    <th style="width:12%">Tanggal Sampai</th>
                    <th style="width:13%">Metode</th>
                    <th style="width:15%" class="text-right">Jumlah Bayar</th>
                    <th style="width:12%">Status</th>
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
                    <td class="text-right">Rp {{ number_format($pem->jumlah_bayar, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge badge-{{ $pem->status_bayar == 'lunas' ? 'lunas' : 'pending' }}">
                            {{ strtoupper($pem->status_bayar) }}
                        </span>
                    </td>
                </tr>
                @empty
                                <tr><td colspan="8" class="no-data">Tidak ada data pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pembayarans->count() > 0)
    <div class="summary">
        <table>
            <tr>
                <td class="label">Total Pembayaran:</td>
                <td class="value">{{ $pembayarans->count() }} transaksi</td>
            </tr>
            <tr>
                <td class="label">Total Nilai:</td>
                <td class="value">Rp {{ number_format($pembayarans->sum('jumlah_bayar'), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Status Lunas:</td>
                <td class="value">{{ $pembayarans->where('status_bayar', 'lunas')->count() }} transaksi</td>
            </tr>
            <tr>
                <td class="label">Status Pending:</td>
                <td class="value">{{ $pembayarans->where('status_bayar', 'pending')->count() }} transaksi</td>
            </tr>
            <tr>
                <td class="label">Nilai Lunas:</td>
                <td class="value">Rp {{ number_format($pembayarans->where('status_bayar', 'lunas')->sum('jumlah_bayar'), 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh Sistem MBG &mdash; {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
