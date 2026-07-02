<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class DistribusiController extends Controller
{
    public function index(Request $request)
    {
        $query = \App\Models\Distribusi::orderBy('tanggal', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('sekolah')) {
            $query->where('nama_sekolah', 'like', '%' . $request->sekolah . '%');
        }
        if ($request->filled('driver')) {
            $query->where('nama_driver', 'like', '%' . $request->driver . '%');
        }

        $distribusis = $query->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari ?? now()->format('Y-m-d'),
            'tanggal_sampai' => $request->tanggal_sampai ?? now()->format('Y-m-d'),
            'sekolah'        => $request->sekolah,
            'driver'         => $request->driver,
        ];

        return view('admin.distribusi.index', compact('distribusis', 'filters'));
    }

    public function exportPdf(Request $request)
    {
        $query = \App\Models\Distribusi::orderBy('tanggal', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('tanggal', '>=', $request->tanggal_dari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
        }
        if ($request->filled('sekolah')) {
            $query->where('nama_sekolah', 'like', '%' . $request->sekolah . '%');
        }
        if ($request->filled('driver')) {
            $query->where('nama_driver', 'like', '%' . $request->driver . '%');
        }

        $distribusis = $query->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari,
            'tanggal_sampai' => $request->tanggal_sampai,
            'sekolah'        => $request->sekolah,
            'driver'         => $request->driver,
        ];

        $pdf = Pdf::loadView('admin.pdf.distribusi', compact('distribusis', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-distribusi-' . now()->format('Ymd-His') . '.pdf');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'nama_sekolah' => 'required|string',
            'nama_driver' => 'required|string',
            'jumlah_porsi_dikirim' => 'required|integer|min:1',
            'jumlah_sisa_kembali' => 'nullable|integer|min:0',
            'keterangan_dibuang' => 'nullable|string'
        ]);

        \App\Models\Distribusi::create($request->all());

        return redirect()->route('distribusi.index')->with('success', 'Data distribusi berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'nama_sekolah' => 'required|string',
            'nama_driver' => 'required|string',
            'jumlah_porsi_dikirim' => 'required|integer|min:1',
            'jumlah_sisa_kembali' => 'nullable|integer|min:0',
            'keterangan_dibuang' => 'nullable|string'
        ]);

        $distribusi = \App\Models\Distribusi::findOrFail($id);
        $distribusi->update($request->all());

        return redirect()->route('distribusi.index')->with('success', 'Data distribusi berhasil diupdate.');
    }

    public function destroy($id)
    {
        $distribusi = \App\Models\Distribusi::findOrFail($id);
        $distribusi->delete();

        return redirect()->route('distribusi.index')->with('success', 'Data distribusi berhasil dihapus.');
    }
}
