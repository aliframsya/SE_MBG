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

class ReportSalesProfitController extends Controller
{

    public function index(Request $request)
    {
        // Data Dropdown
        $suppliers = Supplier::all();
        $bahanBakus = BahanBaku::select('nama')->distinct()->orderBy('nama')->get();
        $menuQuery = Menu::query();


        $menus = $menuQuery->orderBy('nama')->get();

        // 1. Query Dasar & Relasi
        $query = Submission::with([
            'parentSubmission',

            'menu',
            'supplier',
            'details.bahan_baku',
            'details.unit'
        ])
            ->whereNotNull('parent_id');

        // 2. Filter Status & Tipe (Wajib ada)
        $query->where(function ($q) {
            $q->where('status', 'diproses') // atau 'selesai' sesuai kebutuhan Anda
                ->orWhere('tipe', 'disetujui');
        });

        // 3. Filter Tanggal (Dibuat fleksibel: bisa salah satu atau keduanya)
        if ($request->filled('from_date') || $request->filled('to_date')) {
            $query->whereHas('parentSubmission', function ($ps) use ($request) {
                if ($request->filled('from_date')) {
                    $ps->whereDate('tanggal', '>=', $request->from_date);
                }
                if ($request->filled('to_date')) {
                    $ps->whereDate('tanggal', '<=', $request->to_date);
                }
            });
        }


        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // 5. Filter Menu
        if ($request->filled('menu_id')) {
            $query->where('menu_id', $request->menu_id);
        }

        $submissions = $query->latest('id')->paginate(10)->withQueryString();

        // Kalkulasi total
        $totalPageSubtotal = $submissions->sum('selisih');

        return view('report.sales-profit', compact('submissions', 'suppliers', 'totalPageSubtotal', 'bahanBakus', 'menus'));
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
        // Pastikan submission status selesai
        if ($submission->status !== 'selesai') {
            abort(403, 'Hanya submission yang sudah selesai yang dapat digunakan');
        }

        $details = $submission->details()->with([
            'bahan_baku',
            'unit'
        ])->get();

        return response()->json([
            'submission' => [
                'id' => $submission->id,
                'kode' => $submission->kode,
                'tanggal' => $submission->tanggal,
            ],
            'details' => $details->map(function ($detail) {
                $bahanBakuNama = $detail->bahan_baku?->nama ?? '-';
                $satuan = $detail->satuan ?? '-';
                $bahanBakuId = $detail->bahan_baku_id ?? null;
                $qty = $detail->qty ?? null;


                // $satuanId = $detail->recipe?->bahan_baku?->satuan_id ?? $detail->bahanBaku?->satuan_id ?? null;


                return [
                    'bahan_baku_id' => $bahanBakuId,
                    'bahan_baku_nama' => $bahanBakuNama,
                    'qty_digunakan' => $qty,
                    'satuan_id' => $detail->satuan_id,
                    'satuan' => $satuan,
                    'harga_dapur' => $detail->subtotal_dapur ?? 0,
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
            'details.bahan_baku',
            'details.unit'
        ])
            ->onlyChild()
            ->where('kode', $kode)
            ->where('status', 'diproses')
            ->first();

        if (!$submission) {
            abort(404, 'Data penjualan tidak ditemukan');
        }


        $totalHarga = $submission->details->sum('selisih');

        $pdf = Pdf::loadView(
            'report.invoiceReport-sales-profit',
            compact('submission', 'totalHarga')
        );

        // return view('transaction.invoice-sale-kitchen', compact('submission', 'totalHarga'));
        return $pdf->download('Invoice-' . $submission->kode . '.pdf');
    }
}
