<?php

namespace App\Http\Controllers;

use App\Models\Distribusi;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->input('adminlteSearch', $request->input('q', '')));

        $menus = collect();
        $suppliers = collect();
        $purchaseOrders = collect();
        $distribusis = collect();

        if ($query !== '') {
            $needle = mb_strtolower($query);

            $navItems = [
                ['label' => 'Dashboard', 'keywords' => 'dashboard analitik ringkasan grafik', 'route' => 'dashboard.index', 'icon' => 'fas fa-chart-line'],
                ['label' => 'Daftar Supplier', 'keywords' => 'supplier pemasok vendor toko', 'route' => 'master.supplier.index', 'icon' => 'fas fa-truck'],
                ['label' => 'Purchase Order', 'keywords' => 'purchase order po pembelian pesanan', 'route' => 'admin.po.index', 'icon' => 'fas fa-shopping-cart'],
                ['label' => 'Pembayaran', 'keywords' => 'pembayaran bayar transfer lunas', 'route' => 'admin.pembayaran.index', 'icon' => 'fas fa-money-bill-wave'],
                ['label' => 'Penerimaan Barang', 'keywords' => 'penerimaan barang terima qc rijek', 'route' => 'admin.penerimaan.index', 'icon' => 'fas fa-box-open'],
                ['label' => 'Stok Gudang', 'keywords' => 'stok gudang persediaan bahan baku', 'route' => 'admin.stok.index', 'icon' => 'fas fa-warehouse'],
                ['label' => 'Distribusi Makanan', 'keywords' => 'distribusi makanan sekolah driver porsi sisa', 'route' => 'distribusi.index', 'icon' => 'fas fa-shipping-fast'],
                ['label' => 'Data Sekolah', 'keywords' => 'data sekolah penerima tujuan', 'route' => 'master.school.index', 'icon' => 'fas fa-school'],
            ];

            $menus = collect($navItems)->filter(function ($item) use ($needle) {
                return str_contains(mb_strtolower($item['label']), $needle)
                    || str_contains($item['keywords'], $needle);
            })->values();

            $suppliers = Supplier::where('nama', 'like', "%{$query}%")
                ->orWhere('kode', 'like', "%{$query}%")
                ->orWhere('kategori', 'like', "%{$query}%")
                ->limit(10)
                ->get();

            $purchaseOrders = PurchaseOrder::with('supplier')
                ->where('kode_po', 'like', "%{$query}%")
                ->orWhere('status', 'like', "%{$query}%")
                ->orWhereHas('supplier', function ($q) use ($query) {
                    $q->where('nama', 'like', "%{$query}%");
                })
                ->latest()
                ->limit(10)
                ->get();

            $distribusis = Distribusi::where('nama_sekolah', 'like', "%{$query}%")
                ->orWhere('nama_driver', 'like', "%{$query}%")
                ->latest('tanggal')
                ->limit(10)
                ->get();
        }

        $totalResults = $menus->count() + $suppliers->count() + $purchaseOrders->count() + $distribusis->count();

        return view('search.index', compact(
            'query',
            'menus',
            'suppliers',
            'purchaseOrders',
            'distribusis',
            'totalResults'
        ));
    }
}
