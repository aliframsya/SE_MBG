<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenerimaanBarang;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PenerimaanBarangController extends Controller
{
    public function index(Request $request)
    {
        $query = PenerimaanBarang::with('purchaseOrder.supplier')->orderBy('created_at', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->whereDate('tanggal_po', $request->tanggal_dari);
            });
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_terima', $request->tanggal_sampai);
        }
        if ($request->filled('kondisi')) {
            $query->where('kondisi_bahan', 'like', '%' . $request->kondisi . '%');
        }
        if ($request->filled('status_rijek') && $request->status_rijek !== '') {
            $query->where('status_rijek', (bool) $request->status_rijek);
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }

        $penerimaans = $query->get();
        $pendingPOs  = PurchaseOrder::where('status', 'dikirim')->doesntHave('penerimaan')->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari ?? now()->format('Y-m-d'),
            'tanggal_sampai' => $request->tanggal_sampai ?? now()->format('Y-m-d'),
            'kondisi'        => $request->kondisi,
            'status_rijek'   => $request->status_rijek,
            'supplier_id'    => $request->supplier_id,
        ];
        
        $suppliers = Supplier::orderBy('nama', 'asc')->get();

        return view('admin.penerimaan.index', compact('penerimaans', 'pendingPOs', 'filters', 'suppliers'));
    }

    public function exportPdf(Request $request)
    {
        $query = PenerimaanBarang::with('purchaseOrder.supplier')->orderBy('tanggal_terima', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->whereDate('tanggal_po', $request->tanggal_dari);
            });
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_terima', $request->tanggal_sampai);
        }
        if ($request->filled('kondisi')) {
            $query->where('kondisi_bahan', 'like', '%' . $request->kondisi . '%');
        }
        if ($request->filled('status_rijek') && $request->status_rijek !== '') {
            $query->where('status_rijek', (bool) $request->status_rijek);
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }

        $penerimaans = $query->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari,
            'tanggal_sampai' => $request->tanggal_sampai,
            'kondisi'        => $request->kondisi,
            'status_rijek'   => $request->status_rijek,
            'supplier_id'    => $request->supplier_id,
        ];

        $pdf = Pdf::loadView('admin.pdf.penerimaan', compact('penerimaans', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penerimaan-' . now()->format('Ymd-His') . '.pdf');
    }

    public function create(Request $request)
    {
        $poId = $request->query('po_id');
        $po = null;
        if ($poId) {
            $po = PurchaseOrder::findOrFail($poId);
        }
        
        $pendingPOs = PurchaseOrder::where('status', 'dikirim')->doesntHave('penerimaan')->get();
        
        return view('admin.penerimaan.create', compact('po', 'pendingPOs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'po_id' => 'required|exists:purchase_orders,id',
            'tanggal_terima' => 'required|date',
            'kondisi_bahan' => 'required|string',
            'kuantitas_rijek' => 'required|numeric|min:0',
        ]);

        $po = PurchaseOrder::findOrFail($request->po_id);

        if ($po->penerimaan) {
            return redirect()->route('admin.penerimaan.index')->withErrors('PO ini sudah memiliki data penerimaan.');
        }

        $penerimaan = PenerimaanBarang::create([
            'po_id' => $po->id,
            'tanggal_terima' => $request->tanggal_terima,
            'kondisi_bahan' => $request->kondisi_bahan,
            'kuantitas_rijek' => $request->kuantitas_rijek,
            'status_rijek' => $request->kuantitas_rijek > 0,
        ]);

        // QC checking & update stock
        $penerimaan->terimaBahan();
        $penerimaan->prosesRijek();

        $qcStatus = $penerimaan->cekKualitas();

        return redirect()->route('admin.penerimaan.index')->with('success', "Penerimaan barang PO {$po->kode_po} berhasil diproses. QC Status: {$qcStatus}. Stok gudang telah diperbarui.");
    }

    public function show($id)
    {
        $penerimaan = PenerimaanBarang::with('purchaseOrder')->findOrFail($id);
        return view('admin.penerimaan.show', compact('penerimaan'));
    }

    public function edit($id)
    {
        $penerimaan = PenerimaanBarang::with('purchaseOrder')->findOrFail($id);
        // Generally you shouldn't edit receiving if stock is already updated, but for CRUD simulation we can allow basic edits.
        return view('admin.penerimaan.edit', compact('penerimaan'));
    }

    public function update(Request $request, $id)
    {
        $penerimaan = PenerimaanBarang::findOrFail($id);

        $request->validate([
            'tanggal_terima' => 'required|date',
            'kondisi_bahan' => 'required|string',
            'kuantitas_rijek' => 'required|numeric|min:0',
        ]);

        $old_rijek = $penerimaan->kuantitas_rijek;
        $new_rijek = $request->kuantitas_rijek;

        $penerimaan->update([
            'tanggal_terima' => $request->tanggal_terima,
            'kondisi_bahan' => $request->kondisi_bahan,
            'kuantitas_rijek' => $new_rijek,
            'status_rijek' => $new_rijek > 0,
        ]);

        if ($old_rijek != $new_rijek) {
            $diff = $old_rijek - $new_rijek;
            $po = $penerimaan->purchaseOrder;
            if ($po) {
                foreach ($po->details as $detail) {
                    $bahan = $detail->bahanBaku;
                    if ($bahan) {
                        $detail->kuantitas_diterima += $diff;
                        $detail->save();

                        $bahan->qty += $diff;
                        $bahan->save();

                        \App\Models\StokGudang::create([
                            'bahan_baku_id' => $bahan->id,
                            'tanggal_masuk' => now()->toDateString(),
                            'kuantitas' => $diff,
                            'lokasi_gudang' => 'Penyesuaian Edit QC',
                            'metode_fifo' => 'FIFO',
                        ]);
                    }
                }
            }
        }

        return redirect()->route('admin.penerimaan.index')->with('success', "Data penerimaan berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $penerimaan = PenerimaanBarang::findOrFail($id);
        // Note: In real app, deleting this should reverse stock. We will just delete the record for CRUD simulation.
        $penerimaan->delete();

        return redirect()->route('admin.penerimaan.index')->with('success', "Data penerimaan berhasil dihapus.");
    }
}
