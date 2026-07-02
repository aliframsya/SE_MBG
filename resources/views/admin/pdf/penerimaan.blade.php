<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penerimaan Barang (QC)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; background: #fff; }
        .header { background: #6b21a8; color: #fff; padding: 16px 24px; margin-bottom: 18px; }
        .header h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .header p { font-size: 11px; margin-top: 4px; opacity: 0.85; }
        .meta { padding: 0 24px 12px 24px; }
        .meta p { font-size: 10px; color: #555; margin-bottom: 2px; }
        .filter-info { background: #f5f0ff; border-left: 4px solid #6b21a8; padding: 8px 16px; margin: 0 24px 14px 24px; font-size: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #6b21a8; color: #fff; }
        thead th { padding: 8px 10px; text-align: left; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
        tbody tr:nth-child(even) { background: #f8f4ff; }
        tbody tr:nth-child(odd) { background: #ffffff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .badge-aman { background: #c6f6d5; color: #276749; }
        .badge-rijek { background: #fed7d7; color: #9b2c2c; }
        .summary { margin: 16px 24px 0 24px; padding: 12px 16px; background: #f5f0ff; border-radius: 6px; }
        .summary td { padding: 3px 16px 3px 0; font-size: 10px; }
        .summary .label { color: #666; }
        .summary .value { font-weight: bold; color: #6b21a8; }
        .footer { margin-top: 24px; padding: 10px 24px; text-align: right; font-size: 9px; color: #999; border-top: 1px solid #e2e8f0; }
        .table-wrapper { padding: 0 24px; }
        .no-data { text-align: center; padding: 24px; color: #aaa; font-style: italic; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📦 Laporan Penerimaan Barang (QC)</h1>
        <p>MBG &mdash; Sistem Manajemen Bahan Baku &amp; Distribusi</p>
    </div>

    <div class="meta">
        <p><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        <p><strong>Total Data:</strong> {{ $penerimaans->count() }} Penerimaan</p>
    </div>

    @if($filters['tanggal_dari'] || $filters['tanggal_sampai'] || $filters['kondisi'] || $filters['status_rijek'])
    <div class="filter-info">
        <strong>Filter Aktif:</strong>
        @if($filters['tanggal_dari']) &nbsp; Dari: <strong>{{ $filters['tanggal_dari'] }}</strong> @endif
        @if($filters['tanggal_sampai']) &nbsp; Sampai: <strong>{{ $filters['tanggal_sampai'] }}</strong> @endif
        @if($filters['kondisi']) &nbsp; Kondisi: <strong>{{ ucfirst($filters['kondisi']) }}</strong> @endif
        @if($filters['status_rijek'] !== null && $filters['status_rijek'] !== '') &nbsp; Status Rijek: <strong>{{ $filters['status_rijek'] == '1' ? 'Ada Rijek' : 'Aman' }}</strong> @endif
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
                    <th style="width:19%">Kondisi Bahan</th>
                    <th style="width:10%" class="text-right">Qty Rijek</th>
                    <th style="width:12%">Status QC</th>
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
                    <td class="text-right">{{ $pen->kuantitas_rijek }}</td>
                    <td>
                        @if($pen->status_rijek)
                            <span class="badge badge-rijek">Ada Rijek</span>
                        @else
                            <span class="badge badge-aman">Aman</span>
                        @endif
                    </td>
                </tr>
                @empty
                                <tr><td colspan="8" class="no-data">Tidak ada data penerimaan barang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($penerimaans->count() > 0)
    <div class="summary">
        <table>
            <tr>
                <td class="label">Total Penerimaan:</td>
                <td class="value">{{ $penerimaans->count() }} record</td>
            </tr>
            <tr>
                <td class="label">Status Aman:</td>
                <td class="value">{{ $penerimaans->where('status_rijek', false)->count() }}</td>
            </tr>
            <tr>
                <td class="label">Ada Rijek:</td>
                <td class="value">{{ $penerimaans->where('status_rijek', true)->count() }}</td>
            </tr>
            <tr>
                <td class="label">Total Qty Rijek:</td>
                <td class="value">{{ number_format($penerimaans->sum('kuantitas_rijek'), 2) }} unit</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh Sistem MBG &mdash; {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
