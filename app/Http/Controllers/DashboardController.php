<?php

namespace App\Http\Controllers;


use App\Models\Supplier;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if ($user->hasRole('karyawan')) {
            return redirect()->route('karyawan.dashboard');
        }
        $month = $request->query('month');

        // ==========================
        // 2️⃣ Summary
        // ==========================
        $summary = $this->getSummary();

        // ==========================
        // 3️⃣ Chart
        // ==========================
        $monthlyChart = $this->getMonthlySubmission();
        $statusChart = $this->getStatusChart();

        return view('dashboard', compact(
            'summary',
            'monthlyChart',
            'statusChart'
        ));
    }



    /* ===================================================== */
    /* ================= SUMMARY =========================== */
    /* ===================================================== */

    protected function getSummary()
    {
        return [
            'total_supplier' => \App\Models\Supplier::count(),
            'total_po' => \App\Models\PurchaseOrder::count(),
            'total_penerimaan' => \App\Models\PenerimaanBarang::count(),
            'total_stok' => \App\Models\StokGudang::count(),
        ];
    }

    /* ===================================================== */
    /* ================= MONTHLY CHART ===================== */
    /* ===================================================== */

    protected function getMonthlySubmission()
    {
        $query = Submission::selectRaw("
                MONTH(created_at) as month,
                COUNT(*) as total
            ")
            ->whereNull('parent_id')
            ->whereYear('created_at', now()->year)
            ->groupBy('month')
            ->orderBy('month');


        $data = $query->pluck('total', 'month')->toArray();

        // Supaya 12 bulan (Jan - Des) selalu ada
        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = $data[$i] ?? 0;
        }

        return $months;
    }

    /* ===================================================== */
    /* ================= STATUS CHART ====================== */
    /* ===================================================== */

    protected function getStatusChart()
    {
        $query = Submission::selectRaw("
                status,
                COUNT(*) as total_count,
                SUM(total_harga) as total_rupiah
            ")
            ->whereNull('parent_id')
            // Opsional: Jika kamu hanya ingin membatasi 3 status itu saja yang muncul
            ->whereIn('status', ['diajukan', 'diproses', 'selesai'])
            ->groupBy('status');



        return $query->get();
    }

}
