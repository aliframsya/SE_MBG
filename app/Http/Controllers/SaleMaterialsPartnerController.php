<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Sells;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Unit;
use App\Models\Submission;
use App\Models\SubmissionDetails;
use App\Models\Supplier;

class SaleMaterialsPartnerController extends Controller
{


    public function index(Request $request)
    {
        $suppliers = Supplier::all();
        $bahanBakus = BahanBaku::selectRaw('MIN(id) as id, nama')
            ->groupBy('nama')
            ->get();
        // Ambil submission yang statusnya selesai sebagai data penjualan
        $menus = Menu::selectRaw('MIN(id) as id, nama')
            ->groupBy('nama')
            ->get();
        $query = Submission::with([
            'parentSubmission',

            'menu',
            'supplier',
            'details.bahan_baku',
            'details.unit'
        ])
            ->whereNotNull('parent_id')
            ->where(function ($q) use ($request) {
                $q->where(function ($q2) {
                    $q2->where('status', 'diproses')
                        ->orWhere('tipe', 'disetujui');
                });

                if ($request->filled('from_date') || $request->filled('to_date')) {
                    $q->whereHas('submission.parentSubmission', function ($ps) use ($request) {

                    if ($request->filled('from_date')) {
                        $ps->whereDate('tanggal', '>=', $request->from_date);
                    }

                    if ($request->filled('to_date')) {
                        $ps->whereDate('tanggal', '<=', $request->to_date);
                    }

                    });
                }

                if ($request->filled('supplier_id')) {
                    $q->where('supplier_id', $request->supplier_id);
                }
                if ($request->filled('menu_id')) {
                    $selectedMenu = Menu::find($request->menu_id);

                    if ($selectedMenu) {
                        $q->whereHas('menu', function ($mq) use ($selectedMenu) {
                            $mq->where('nama', $selectedMenu->nama);
                        });
                    }
                }
            })
            ->latest('id');

        $submissions = $query->paginate(10)->withQueryString();

        $totalPageSubtotal = $submissions->getCollection()->sum(function ($submission) {
            return $submission->details->sum('subtotal_mitra');
        });

        return view('transaction.sale-materials-partner', compact('submissions', 'suppliers', 'totalPageSubtotal', 'bahanBakus', 'menus'));
    }

    public function getBahan()
    {
        $bahanBaku = BahanBaku::select('id', 'nama')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nama' => $item->nama,
                ];
            });

        return response()->json($bahanBaku);
    }

    

    public function printInvoice($kode)
    {
        // Ambil submission berdasarkan kode
        $submission = Submission::with([
            'parentSubmission',

            'menu',
            'supplier',
            'details.bahan_baku',
            'details.unit'
        ])
            ->onlyChild()
            ->where('kode', $kode)
            ->where('status', 'diproses')
            ->first();

        // dd(submission::where('kode', $kode)->value('status'));

        if (!$submission) {
            abort(404, 'Data penjualan tidak ditemukan');
        }


        

        // Hitung total harga dari detail
        $totalHarga = $submission->details->sum('subtotal_mitra');

        $pdf = Pdf::loadView(
            'transaction.invoice-sale-partner',
            compact('submission', 'totalHarga')
        );

        // return view('transaction.invoice-sale-partner', compact('submission', 'totalHarga'));
        return $pdf->download('Invoice-' . $submission->kode . '_' . date('d-m-Y') . '.pdf');
    }

    
}
