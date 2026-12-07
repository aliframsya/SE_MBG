<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\PurchaseOrder;
use App\Models\School;
use App\Models\Supplier;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) ($request->input('q') ?? $request->input('adminlteSearch', '')));
        $qLower = strtolower($query);

        $menus = [
            ['title' => 'Dashboard', 'keywords' => ['dashboard', 'ringkasan', 'beranda', 'pengajuan', 'grafik'], 'route' => route('dashboard.index'), 'icon' => 'fas fa-chart-line', 'desc' => 'Ringkasan data operasional dan grafik'],
            ['title' => 'Daftar Supplier', 'keywords' => ['supplier', 'pemasok', 'vendor', 'daftar supplier'], 'route' => route('master.supplier.index'), 'icon' => 'fas fa-store', 'desc' => 'Kelola data supplier dan kategori produk'],
            ['title' => 'Bahan Baku', 'keywords' => ['bahan', 'bahan baku', 'bumbu', 'produk'], 'route' => route('dashboard.master.bahan-baku.index'), 'icon' => 'fas fa-cubes', 'desc' => 'Kelola daftar bahan baku masakan'],
            ['title' => 'Purchase Order (PO)', 'keywords' => ['po', 'purchase order', 'pesanan', 'pesan barang', 'order'], 'route' => route('admin.po.index'), 'icon' => 'fas fa-shopping-cart', 'desc' => 'Buat dan kelola Purchase Order ke supplier'],
            ['title' => 'Pembayaran', 'keywords' => ['pembayaran', 'bayar', 'transfer', 'lunas', 'keuangan'], 'route' => route('admin.pembayaran.index'), 'icon' => 'fas fa-money-bill-wave', 'desc' => 'Catat dan konfirmasi pembayaran PO'],
            ['title' => 'Penerimaan Barang', 'keywords' => ['penerimaan', 'qc', 'terima barang', 'mutu', 'rijek'], 'route' => route('admin.penerimaan.index'), 'icon' => 'fas fa-boxes', 'desc' => 'Pemeriksaan mutu dan penerimaan barang PO'],
            ['title' => 'Stok Gudang', 'keywords' => ['stok', 'gudang', 'fifo', 'inventori'], 'route' => route('admin.stok.index'), 'icon' => 'fas fa-warehouse', 'desc' => 'Kelola lot stok FIFO di gudang'],
            ['title' => 'Distribusi Makanan', 'keywords' => ['distribusi', 'pengiriman', 'makanan', 'driver', 'porsi'], 'route' => route('distribusi.index'), 'icon' => 'fas fa-truck', 'desc' => 'Pencatatan pembagian makanan ke sekolah'],
            ['title' => 'Data Sekolah', 'keywords' => ['sekolah', 'data sekolah', 'penerima', 'siswa'], 'route' => route('master.school.index'), 'icon' => 'fas fa-school', 'desc' => 'Kelola data sekolah penerima manfaat MBG'],
            ['title' => 'Notifikasi', 'keywords' => ['notifikasi', 'peringatan', 'stok kritis', 'bell'], 'route' => route('notifications.index'), 'icon' => 'fas fa-bell', 'desc' => 'Lihat notifikasi stok kritis dan sistem'],
        ];

        $matchedMenus = collect($menus)->filter(function ($item) use ($qLower) {
            if ($qLower === '') {
                return true;
            }
            if (str_contains(strtolower($item['title']), $qLower) || str_contains(strtolower($item['desc']), $qLower)) {
                return true;
            }
            foreach ($item['keywords'] as $kw) {
                if (str_contains($kw, $qLower) || str_contains($qLower, $kw)) {
                    return true;
                }
            }
            return false;
        })->values();

        $suppliers = collect();
        $bahanBakus = collect();
        $purchaseOrders = collect();
        $schools = collect();

        if ($query !== '') {
            $suppliers = Supplier::where('nama', 'like', "%{$query}%")
                ->orWhere('kode', 'like', "%{$query}%")
                ->orWhere('kategori', 'like', "%{$query}%")
                ->limit(10)
                ->get();

            $bahanBakus = BahanBaku::where('nama', 'like', "%{$query}%")
                ->orWhere('kode', 'like', "%{$query}%")
                ->limit(10)
                ->get();

            $purchaseOrders = PurchaseOrder::with('supplier')
                ->where('kode_po', 'like', "%{$query}%")
                ->orWhereHas('supplier', fn($q) => $q->where('nama', 'like', "%{$query}%"))
                ->limit(10)
                ->get();

            $schools = School::where('name', 'like', "%{$query}%")
                ->orWhere('address', 'like', "%{$query}%")
                ->orWhere('city', 'like', "%{$query}%")
                ->limit(10)
                ->get();
        }

        return view('search.index', compact(
            'query',
            'matchedMenus',
            'suppliers',
            'bahanBakus',
            'purchaseOrders',
            'schools'
        ));
    }
}
