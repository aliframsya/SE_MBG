<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Gudang (FIFO)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; background: #fff; }
        .header { background: #b45309; color: #fff; padding: 16px 24px; margin-bottom: 18px; }
        .header h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .header p { font-size: 11px; margin-top: 4px; opacity: 0.85; }
        .meta { padding: 0 24px 12px 24px; }
        .meta p { font-size: 10px; color: #555; margin-bottom: 2px; }
        .filter-info { background: #fffbeb; border-left: 4px solid #b45309; padding: 8px 16px; margin: 0 24px 14px 24px; font-size: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #b45309; color: #fff; }
        thead th { padding: 8px 10px; text-align: left; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
        tbody tr:nth-child(even) { background: #fffbf0; }
        tbody tr:nth-child(odd) { background: #ffffff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .badge-habis { background: #fed7d7; color: #9b2c2c; }
        .badge-kritis { background: #fefcbf; color: #744210; }
        .badge-aman { background: #c6f6d5; color: #276749; }
        .summary { margin: 16px 24px 0 24px; padding: 12px 16px; background: #fffbeb; border-radius: 6px; }
        .summary td { padding: 3px 16px 3px 0; font-size: 10px; }
        .summary .label { color: #666; }
        .summary .value { font-weight: bold; color: #b45309; }
        .footer { margin-top: 24px; padding: 10px 24px; text-align: right; font-size: 9px; color: #999; border-top: 1px solid #e2e8f0; }
        .table-wrapper { padding: 0 24px; }
        .no-data { text-align: center; padding: 24px; color: #aaa; font-style: italic; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏭 Laporan Stok Gudang (FIFO)</h1>
        <p>MBG &mdash; Sistem Manajemen Bahan Baku &amp; Distribusi</p>
    </div>

    <div class="meta">
        <p><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        <p><strong>Total Lot:</strong> {{ $stokGudangs->count() }} lot stok</p>
    </div>

    @if($filters['tanggal_dari'] || $filters['tanggal_sampai'] || $filters['status_stok'] || $filters['lokasi'])
    <div class="filter-info">
        <strong>Filter Aktif:</strong>
        @if($filters['tanggal_dari']) &nbsp; Dari: <strong>{{ $filters['tanggal_dari'] }}</strong> @endif
        @if($filters['tanggal_sampai']) &nbsp; Sampai: <strong>{{ $filters['tanggal_sampai'] }}</strong> @endif
        @if($filters['status_stok']) &nbsp; Status: <strong>{{ ucfirst(str_replace('_', ' ', $filters['status_stok'])) }}</strong> @endif
        @if($filters['lokasi']) &nbsp; Lokasi: <strong>{{ $filters['lokasi'] }}</strong> @endif
    </div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:8%">Metode</th>
                    <th style="width:22%">Bahan Baku</th>
                    <th style="width:15%">Dapur</th>
                    <th style="width:13%" class="text-right">Kuantitas</th>
                    <th style="width:12%">Status</th>
                    <th style="width:13%">Tanggal Masuk</th>
                    <th style="width:12%">Lokasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stokGudangs as $i => $stok)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $stok->metode_fifo }}</td>
                    <td><strong>{{ $stok->bahanBaku->nama }}</strong></td>
                    <td>{{ $stok->bahanBaku->kitchen->nama ?? 'Pusat' }}</td>
                    <td class="text-right">{{ (float) $stok->kuantitas }}</td>
                    <td>
                        @if($stok->kuantitas <= 0)
                            <span class="badge badge-habis">Habis</span>
                        @elseif($stok->kuantitas <= 50)
                            <span class="badge badge-kritis">Kritis ⚠</span>
                        @else
                            <span class="badge badge-aman">Aman</span>
                        @endif
                    </td>
                    <td>{{ \Carbon\Carbon::parse($stok->tanggal_masuk)->format('d/m/Y') }}</td>
                    <td>{{ $stok->lokasi_gudang ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="no-data">Tidak ada data stok gudang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($stokGudangs->count() > 0)
    <div class="summary">
        <table>
            <tr>
                <td class="label">Total Lot:</td>
                <td class="value">{{ $stokGudangs->count() }} lot</td>
            </tr>
            <tr>
                <td class="label">Lot Aman (&gt;50):</td>
                <td class="value">{{ $stokGudangs->filter(fn($s) => $s->kuantitas > 50)->count() }}</td>
            </tr>
            <tr>
                <td class="label">Lot Kritis (1–50):</td>
                <td class="value">{{ $stokGudangs->filter(fn($s) => $s->kuantitas > 0 && $s->kuantitas <= 50)->count() }}</td>
            </tr>
            <tr>
                <td class="label">Lot Habis (≤0):</td>
                <td class="value">{{ $stokGudangs->filter(fn($s) => $s->kuantitas <= 0)->count() }}</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh Sistem MBG &mdash; {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
