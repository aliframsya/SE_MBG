<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Distribusi Makanan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; background: #fff; }
        .header { background: #be123c; color: #fff; padding: 16px 24px; margin-bottom: 18px; }
        .header h1 { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .header p { font-size: 11px; margin-top: 4px; opacity: 0.85; }
        .meta { padding: 0 24px 12px 24px; }
        .meta p { font-size: 10px; color: #555; margin-bottom: 2px; }
        .filter-info { background: #fff1f2; border-left: 4px solid #be123c; padding: 8px 16px; margin: 0 24px 14px 24px; font-size: 10px; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #be123c; color: #fff; }
        thead th { padding: 8px 10px; text-align: left; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
        tbody tr:nth-child(even) { background: #fff5f7; }
        tbody tr:nth-child(odd) { background: #ffffff; }
        tbody td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 10px; vertical-align: middle; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .badge-habis { background: #c6f6d5; color: #276749; }
        .badge-sisa { background: #fed7d7; color: #9b2c2c; }
        .summary { margin: 16px 24px 0 24px; padding: 12px 16px; background: #fff1f2; border-radius: 6px; }
        .summary td { padding: 3px 16px 3px 0; font-size: 10px; }
        .summary .label { color: #666; }
        .summary .value { font-weight: bold; color: #be123c; }
        .footer { margin-top: 24px; padding: 10px 24px; text-align: right; font-size: 9px; color: #999; border-top: 1px solid #e2e8f0; }
        .table-wrapper { padding: 0 24px; }
        .no-data { text-align: center; padding: 24px; color: #aaa; font-style: italic; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🚚 Laporan Distribusi Makanan (Food Waste)</h1>
        <p>MBG &mdash; Sistem Manajemen Bahan Baku &amp; Distribusi</p>
    </div>

    <div class="meta">
        <p><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }}</p>
        <p><strong>Total Data:</strong> {{ $distribusis->count() }} Log Distribusi</p>
    </div>

    @if($filters['tanggal_dari'] || $filters['tanggal_sampai'] || $filters['sekolah'] || $filters['driver'])
    <div class="filter-info">
        <strong>Filter Aktif:</strong>
        @if($filters['tanggal_dari']) &nbsp; Dari: <strong>{{ $filters['tanggal_dari'] }}</strong> @endif
        @if($filters['tanggal_sampai']) &nbsp; Sampai: <strong>{{ $filters['tanggal_sampai'] }}</strong> @endif
        @if($filters['sekolah']) &nbsp; Sekolah: <strong>{{ $filters['sekolah'] }}</strong> @endif
        @if($filters['driver']) &nbsp; Driver: <strong>{{ $filters['driver'] }}</strong> @endif
    </div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:14%">Tanggal</th>
                    <th style="width:22%">Sekolah Tujuan</th>
                    <th style="width:18%">Driver</th>
                    <th style="width:14%" class="text-right">Porsi Kirim</th>
                    <th style="width:13%">Sisa / Waste</th>
                    <th style="width:14%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($distribusis as $i => $d)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($d->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ $d->nama_sekolah }}</td>
                    <td>{{ $d->nama_driver }}</td>
                    <td class="text-right">{{ $d->jumlah_porsi_dikirim }} porsi</td>
                    <td>
                        @if($d->jumlah_sisa_kembali > 0)
                            <span class="badge badge-sisa">{{ $d->jumlah_sisa_kembali }} sisa</span>
                        @else
                            <span class="badge badge-habis">Habis</span>
                        @endif
                    </td>
                    <td>{{ $d->keterangan_dibuang ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="no-data">Tidak ada data distribusi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($distribusis->count() > 0)
    <div class="summary">
        <table>
            <tr>
                <td class="label">Total Distribusi:</td>
                <td class="value">{{ $distribusis->count() }} log</td>
            </tr>
            <tr>
                <td class="label">Total Porsi Dikirim:</td>
                <td class="value">{{ number_format($distribusis->sum('jumlah_porsi_dikirim'), 0) }} porsi</td>
            </tr>
            <tr>
                <td class="label">Total Sisa / Food Waste:</td>
                <td class="value">{{ number_format($distribusis->sum('jumlah_sisa_kembali'), 0) }} porsi</td>
            </tr>
            <tr>
                <td class="label">Distribusi Tanpa Sisa:</td>
                <td class="value">{{ $distribusis->filter(fn($d) => ($d->jumlah_sisa_kembali ?? 0) == 0)->count() }} log</td>
            </tr>
        </table>
    </div>
    @endif

    <div class="footer">
        Dicetak otomatis oleh Sistem MBG &mdash; {{ now()->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
