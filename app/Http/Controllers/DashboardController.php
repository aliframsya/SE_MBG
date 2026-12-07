<?php

namespace App\Http\Controllers;


use App\Models\Distribusi;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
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
        $data = Distribusi::selectRaw("
                MONTH(tanggal) as month,
                SUM(jumlah_porsi_dikirim) as total
            ")
            ->whereYear('tanggal', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = (int) ($data[$i] ?? 0);
        }

        return $months;
    }

    /* ===================================================== */
    /* ================= STATUS CHART ====================== */
    /* ===================================================== */

    protected function getStatusChart()
    {
        return PurchaseOrder::selectRaw("
                status,
                COUNT(*) as total_count,
                SUM(total_harga) as total_rupiah
            ")
            ->groupBy('status')
            ->get();
    }

}
