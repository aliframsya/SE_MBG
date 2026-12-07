<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Purchase Order</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; background: #fff; }
        .header { background: #1a3c6e; color: #fff; padding: 16px 24px; margin-bottom: 18px; }
        .header h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .header p { font-size: 11px; margin-top: 4px; opacity: 0.85; }
        .meta { padding: 0 24px 12px 24px; display: flex; justify-content: space-between; }
        .meta-left p { font-size: 10px; color: #555; margin-bottom: 2px; }
        .meta-right { text-align: right; font-size: 10px; color: #555; }
        .filter-info { background: #f0f4f8; border-left: 4px solid #1a3c6e; padding: 8px 16px; margin: 0 24px 14px 24px; font-size: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin: 0 0 0 0; }
        thead { background: #1a3c6e; color: #fff; }
        thead th { padding: 8px 10px; text-align: left; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
        tbody tr:nth-child(even) { background: #f5f8fc; }
        tbody tr:nth-child(odd) { background: #ffffff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .badge-draft { background: #e2e8f0; color: #4a5568; }
        .badge-dikirim { background: #bee3f8; color: #2b6cb0; }
        .badge-selesai { background: #c6f6d5; color: #276749; }
        .badge-dibatalkan { background: #fed7d7; color: #9b2c2c; }
        .summary { margin: 16px 24px 0 24px; padding: 12px 16px; background: #f0f4f8; border-radius: 6px; }
        .summary table { width: auto; }
        .summary td { padding: 3px 16px 3px 0; font-size: 10px; }
        .summary .label { color: #666; }
        .summary .value { font-weight: bold; color: #1a3c6e; }
        .footer { margin-top: 24px; padding: 10px 24px; text-align: right; font-size: 9px; color: #999; border-top: 1px solid #e2e8f0; }
        .table-wrapper { padding: 0 24px; }
        .no-data { text-align: center; padding: 24px; color: #aaa; font-style: italic; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🛒 Laporan Purchase Order (PO)</h1>
        <p>MBG &mdash; Sistem Manajemen Bahan Baku &amp; Distribusi</p>
    </div>

    <div class="meta">
        <div class="meta-left">
            <p><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }}</p>
            <p><strong>Total Data:</strong> {{ $purchaseOrders->count() }} PO</p>
        </div>
        <div class="meta-right">
            <p>Halaman: <span>1</span></p>
        </div>
    </div>

    @if($filters['tanggal_dari'] || $filters['tanggal_sampai'] || $filters['status'])
    <div class="filter-info">
        <strong>Filter Aktif:</strong>
        @if($filters['tanggal_dari']) &nbsp; Dari: <strong>{{ $filters['tanggal_dari'] }}</strong> @endif
        @if($filters['tanggal_sampai']) &nbsp; Sampai: <strong>{{ $filters['tanggal_sampai'] }}</strong> @endif
        @if($filters['status']) &nbsp; Status: <strong>{{ strtoupper($filters['status']) }}</strong> @endif
    </div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:13%">Kode PO</th>
                    <th style="width:17%">Supplier</th>
                    <th style="width:12%">Tanggal Dari</th>
                    <th style="width:12%">Tanggal Sampai</th>
                    <th style="width:16%" class="text-right">Total Harga</th>
                    <th style="width:12%">Status</th>
                    <th style="width:13%">Item</th>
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
                    <td class="text-right">Rp {{ number_format($po->total_harga, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $cls = ['draft' => 'draft', 'dikirim' => 'dikirim', 'selesai' => 'selesai', 'dibatalkan' => 'dibatalkan'];
                        @endphp
                        <span class="badge badge-{{ $cls[$po->status] ?? 'draft' }}">{{ strtoupper($po->status) }}</span>
                    </td>
                    <td>{{ $po->details->count() }} item</td>
                </tr>
                @empty
                <tr><td colspan="8" class="no-data">Tidak ada data Purchase Order.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($purchaseOrders->count() > 0)
    <div class="summary">
        <table>
            <tr>
                <td class="label">Total PO:</td>
                <td class="value">{{ $purchaseOrders->count() }} PO</td>
            </tr>
            <tr>
                <td class="label">Total Nilai:</td>
                <td class="value">Rp {{ number_format($purchaseOrders->sum('total_harga'), 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">PO Selesai:</td>
                <td class="value">{{ $purchaseOrders->where('status', 'selesai')->count() }}</td>
            </tr>
            <tr>
                <td class="label">PO Draft:</td>
                <td class="value">{{ $purchaseOrders->where('status', 'draft')->count() }}</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh Sistem MBG &mdash; {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
