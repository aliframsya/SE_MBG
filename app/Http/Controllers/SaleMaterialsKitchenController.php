<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Sells;

use App\Models\BahanBaku;
use App\Models\Unit;
use App\Models\Submission;
use App\Models\SubmissionDetails;
use App\Models\Supplier;
use App\Models\Menu;

class SaleMaterialsKitchenController extends Controller
{

    public function index(Request $request)
    {
        $suppliers = Supplier::all();
        $bahanBakus = BahanBaku::selectRaw('MIN(id) as id, nama')
            ->groupBy('nama')
            ->get();
        $menus = Menu::selectRaw('MIN(id) as id, nama')
            ->groupBy('nama')
            ->get();

        $query = Submission::with([
            'parentSubmission',

            'menu',
            'supplier',
            'details.unit',
            'details.bahan_baku'
        ])
            ->whereNotNull('parent_id')
            ->where(function ($q) use ($request) {
                $q->where(function ($q2) {
                    $q2->where('status', 'diproses')
                        ->orWhere('tipe', 'disetujui');
                });

                $q->whereHas('parentSubmission', function ($ps) use ($request) {

                    if ($request->filled('from_date')) {
                        $ps->whereDate('tanggal', '>=', $request->from_date);
                    }

                    if ($request->filled('to_date')) {
                        $ps->whereDate('tanggal', '<=', $request->to_date);
                    }
                });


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
            return $submission->details->sum('subtotal_dapur');
        });

        return view('transaction.sale-materials-kitchen', compact('submissions', 'suppliers', 'totalPageSubtotal', 'bahanBakus', 'menus'));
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

    public function getSubmissionDetails(Submission $submission)
    {
        // Load relasi unit dan bahan baku
        $submission->load(['details.unit', 'details.bahan_baku']);

        return response()->json([
            'submission' => [
                'id' => $submission->id,
                'kode' => $submission->kode,
                'tanggal' => $submission->tanggal,
            ],
            'details' => $submission->details->map(function ($detail) {
                return [
                    'bahan_baku_id' => $detail->bahan_baku_id,
                    'bahan_baku_nama' => $detail->bahan_baku->nama ?? '-',
                    'qty_digunakan' => $detail->qty_digunakan,
                    'satuan' => $detail->unit->satuan ?? '-', // Mengambil dari relasi unit di model
                    'harga_dapur' => $detail->harga_dapur ?? 0,
                    'subtotal' => $detail->subtotal_dapur ?? 0,
                ];
            })
        ]);
    }


    public function printInvoice($kode)
    {
        // Ambil submission berdasarkan kode
        $submission = Submission::with([
            'parentSubmission',

            'menu',
            'supplier',
            'details.unit',
            'details.bahan_baku'
        ])
            ->onlyChild()
            ->where('kode', $kode)
            ->where('status', 'diproses')
            ->first();

        if (!$submission) {
            abort(404, 'Data penjualan tidak ditemukan');
        }

        // Hitung total harga dari detail
        $totalHarga = $submission->details()->get()->sum(function ($detail) {
            $hargaDapur = $detail->subtotal_dapur ?? 0;
            return $hargaDapur;
        });

        $pdf = Pdf::loadView(
            'transaction.invoice-sale-kitchen',
            compact('submission', 'totalHarga')
        );

        // return view('transaction.invoice-sale-kitchen', compact('submission', 'totalHarga'));
        return $pdf->download('Invoice-' . $submission->kode . '.pdf');
    }
}
