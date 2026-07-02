<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $query = Pembayaran::with('purchaseOrder.supplier')->orderBy('created_at', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->whereDate('tanggal_po', $request->tanggal_dari);
            });
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_bayar', $request->tanggal_sampai);
        }
        if ($request->filled('status')) {
            $query->where('status_bayar', $request->status);
        }
        if ($request->filled('metode')) {
            $query->where('metode_bayar', $request->metode);
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }
        if ($request->filled('kode_po')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('kode_po', 'like', '%' . $request->kode_po . '%');
            });
        }

        $pembayarans = $query->get();
        $pendingPOs  = PurchaseOrder::where('status', 'dikirim')->doesntHave('pembayaran')->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari ?? now()->format('Y-m-d'),
            'tanggal_sampai' => $request->tanggal_sampai ?? now()->format('Y-m-d'),
            'status'         => $request->status,
            'metode'         => $request->metode,
            'supplier_id'    => $request->supplier_id,
            'kode_po'        => $request->kode_po,
        ];

        $suppliers = Supplier::orderBy('nama', 'asc')->get();

        return view('admin.pembayaran.index', compact('pembayarans', 'pendingPOs', 'filters', 'suppliers'));
    }

    public function exportPdf(Request $request)
    {
        $query = Pembayaran::with('purchaseOrder.supplier')->orderBy('tanggal_bayar', 'desc');

        if ($request->filled('tanggal_dari')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->whereDate('tanggal_po', $request->tanggal_dari);
            });
        }
        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('tanggal_bayar', $request->tanggal_sampai);
        }
        if ($request->filled('status')) {
            $query->where('status_bayar', $request->status);
        }
        if ($request->filled('metode')) {
            $query->where('metode_bayar', $request->metode);
        }
        if ($request->filled('supplier_id')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
            });
        }
        if ($request->filled('kode_po')) {
            $query->whereHas('purchaseOrder', function($q) use ($request) {
                $q->where('kode_po', 'like', '%' . $request->kode_po . '%');
            });
        }

        $pembayarans = $query->get();
        $filters = [
            'tanggal_dari'   => $request->tanggal_dari,
            'tanggal_sampai' => $request->tanggal_sampai,
            'status'         => $request->status,
            'metode'         => $request->metode,
            'supplier_id'    => $request->supplier_id,
            'kode_po'        => $request->kode_po,
        ];

        $suppliers = Supplier::all(); // for mapping supplier id to name in PDF if needed
        $supplier_name = '-';
        if($request->filled('supplier_id')) {
            $supplier_name = Supplier::find($request->supplier_id)?->nama ?? '-';
        }

        $pdf = Pdf::loadView('admin.pdf.pembayaran', compact('pembayarans', 'filters', 'supplier_name'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-pembayaran-' . now()->format('Ymd-His') . '.pdf');
    }

    public function create(Request $request)
    {
        $poId = $request->query('po_id');
        $po = null;
        if ($poId) {
            $po = PurchaseOrder::findOrFail($poId);
        }
        
        $pendingPOs = PurchaseOrder::where('status', 'dikirim')->doesntHave('pembayaran')->get();
        
        return view('admin.pembayaran.create', compact('po', 'pendingPOs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'po_id' => 'required|exists:purchase_orders,id',
            'tanggal_bayar' => 'required|date',
            'metode_bayar' => 'required|string',
            'bukti_transfer' => 'nullable|image|max:2048',
        ]);

        $po = PurchaseOrder::findOrFail($request->po_id);

        // Check if payment already exists
        if ($po->pembayaran) {
            return redirect()->route('admin.pembayaran.index')->withErrors('PO ini sudah memiliki data pembayaran.');
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiPath = $request->file('bukti_transfer')->store('uploads/bukti_pembayaran', 'public');
        }

        $pembayaran = Pembayaran::create([
            'po_id' => $po->id,
            'tanggal_bayar' => $request->tanggal_bayar,
            'jumlah_bayar' => $po->total_harga,
            'metode_bayar' => $request->metode_bayar,
            'status_bayar' => 'pending',
            'bukti_transfer' => $buktiPath,
        ]);

        $pembayaran->prosesPembayaran();

        return redirect()->route('admin.pembayaran.index')->with('success', "Pembayaran untuk PO {$po->kode_po} berhasil diproses.");
    }

    public function show($id)
    {
        $pembayaran = Pembayaran::with('purchaseOrder')->findOrFail($id);
        return view('admin.pembayaran.show', compact('pembayaran'));
    }

    public function edit($id)
    {
        $pembayaran = Pembayaran::with('purchaseOrder')->findOrFail($id);
        if ($pembayaran->status_bayar == 'lunas') {
            return redirect()->route('admin.pembayaran.index')->withErrors('Pembayaran yang sudah lunas tidak dapat diubah.');
        }
        
        return view('admin.pembayaran.edit', compact('pembayaran'));
    }

    public function update(Request $request, $id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        if ($pembayaran->status_bayar == 'lunas') {
            return redirect()->route('admin.pembayaran.index')->withErrors('Pembayaran yang sudah lunas tidak dapat diubah.');
        }

        $request->validate([
            'tanggal_bayar' => 'required|date',
            'metode_bayar' => 'required|string',
            'bukti_transfer' => 'nullable|image|max:2048',
        ]);

        $data = [
            'tanggal_bayar' => $request->tanggal_bayar,
            'metode_bayar' => $request->metode_bayar,
        ];

        if ($request->hasFile('bukti_transfer')) {
            $data['bukti_transfer'] = $request->file('bukti_transfer')->store('uploads/bukti_pembayaran', 'public');
        }

        $pembayaran->update($data);

        return redirect()->route('admin.pembayaran.index')->with('success', "Data pembayaran berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        if ($pembayaran->status_bayar == 'lunas') {
            return redirect()->route('admin.pembayaran.index')->withErrors('Pembayaran yang sudah lunas tidak dapat dihapus.');
        }

        $pembayaran->delete();

        return redirect()->route('admin.pembayaran.index')->with('success', "Data pembayaran berhasil dihapus.");
    }

    public function konfirmasi($id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        $pembayaran->konfirmasiBayar();
        
        return back()->with('success', "Pembayaran untuk PO {$pembayaran->purchaseOrder->kode_po} berhasil dikonfirmasi lunas.");
    }
}
