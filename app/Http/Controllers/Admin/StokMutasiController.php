<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StokMutasi;
use App\Models\BahanBaku;
use App\Models\StokGudang;
use Illuminate\Http\Request;

class StokMutasiController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'bahan_baku_id' => 'required|exists:bahan_baku,id',
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:0.1',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $bahan = BahanBaku::findOrFail($request->bahan_baku_id);
        
        // Prevent negative stock on keluar
        if ($request->jenis == 'keluar' && StokGudang::cekStokTersedia($bahan->id) < $request->jumlah) {
            return response()->json(['success' => false, 'message' => 'Stok tidak cukup untuk pengeluaran!']);
        }

        // Adjust actual stock
        if ($request->jenis == 'masuk') {
            $bahan->stok += $request->jumlah;
            $bahan->qty += $request->jumlah;
        } else {
            $bahan->stok -= $request->jumlah;
            $bahan->qty -= $request->jumlah;
        }
        $bahan->save();

        StokMutasi::create([
            'bahan_baku_id' => $request->bahan_baku_id,
            'jenis' => $request->jenis,
            'jumlah' => $request->jumlah,
            'keterangan' => $request->keterangan ?? 'Manual input',
            'tanggal' => $request->tanggal,
        ]);

        // Sync lots with new actual stock
        StokGudang::rekonsiliasiFIFO($bahan->id);

        return response()->json(['success' => true, 'message' => 'Mutasi berhasil ditambahkan.']);
    }

    public function update(Request $request, $id)
    {
        $mutasi = StokMutasi::findOrFail($id);

        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:0.1',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string',
        ]);

        $bahan = BahanBaku::findOrFail($mutasi->bahan_baku_id);

        // Reverse old effect
        if ($mutasi->jenis == 'masuk') {
            $bahan->stok -= $mutasi->jumlah;
            $bahan->qty -= $mutasi->jumlah;
        } else {
            $bahan->stok += $mutasi->jumlah;
            $bahan->qty += $mutasi->jumlah;
        }

        // Apply new effect
        if ($request->jenis == 'masuk') {
            $bahan->stok += $request->jumlah;
            $bahan->qty += $request->jumlah;
        } else {
            $bahan->stok -= $request->jumlah;
            $bahan->qty -= $request->jumlah;
        }

        if ($bahan->stok < 0) {
            return response()->json(['success' => false, 'message' => 'Update gagal: Stok akan menjadi minus!']);
        }

        $bahan->save();

        $mutasi->update([
            'jenis' => $request->jenis,
            'jumlah' => $request->jumlah,
            'keterangan' => $request->keterangan ?? 'Manual edit',
            'tanggal' => $request->tanggal,
        ]);

        // Sync lots
        StokGudang::rekonsiliasiFIFO($bahan->id);

        return response()->json(['success' => true, 'message' => 'Mutasi berhasil diperbarui.']);
    }

    public function destroy($id)
    {
        $mutasi = StokMutasi::findOrFail($id);
        $bahan = BahanBaku::findOrFail($mutasi->bahan_baku_id);

        // Reverse the effect
        if ($mutasi->jenis == 'masuk') {
            $bahan->stok -= $mutasi->jumlah;
            $bahan->qty -= $mutasi->jumlah;
        } else {
            $bahan->stok += $mutasi->jumlah;
            $bahan->qty += $mutasi->jumlah;
        }

        if ($bahan->stok < 0) {
            return response()->json(['success' => false, 'message' => 'Hapus gagal: Stok akan menjadi minus!']);
        }

        $bahan->save();
        $mutasi->delete();

        // Sync lots
        StokGudang::rekonsiliasiFIFO($bahan->id);

        return response()->json(['success' => true, 'message' => 'Mutasi berhasil dihapus.']);
    }
}
