<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Concerns\HasPerPage;

class BahanBakuController extends Controller
{
    use HasPerPage;
    // Tampilkan halaman bahan baku
    public function index(Request $request)
    {
        $user = Auth::user();

        $canManage = $this->canManage();



        // -----------------------------------------------------------
        // 2. QUERY DATA BAHAN BAKU
        // -----------------------------------------------------------
        $query = BahanBaku::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('kode', 'LIKE', "%{$search}%");
            });
        }

        $items = $query->orderBy('nama')->paginate($this->resolvePerPage($request))
               ->withQueryString();

        $nextKode = $this->generateKode('K01');

        return view('dashboard.master.bahan-baku.index', compact('items', 'nextKode', 'canManage'));
    }

    // Generate kode bahan baku: 2 digit + kode dapur
    private function generateKode($kodeDapur)
    {
        $lastItem = BahanBaku::withTrashed()
            ->where('kode', 'LIKE', "BN{$kodeDapur}%")
            ->orderBy('kode', 'desc')
            ->first();

        if (!$lastItem) {
            return 'BN' . $kodeDapur . '111';
        }

        $lastNumber = (int) substr($lastItem->kode, -3);
        $nextNumber = $lastNumber + 1;

        if ($nextNumber > 999)
            $nextNumber = 999;

        $num = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        return 'BN' . $kodeDapur . $num;
    }

    // Simpan bahan baku baru
    public function store(Request $request)
    {
        if (!$this->canManage()) {
            abort(403, 'Anda tidak memiliki akses untuk menambah data.');
        }

        $user = Auth::user();

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bahan_baku')->whereNull('deleted_at'),
            ],
            'harga' => 'nullable|numeric|min:0',
            'total_stok' => 'nullable|numeric|min:0', // Menangkap input total_stok
        ]);

        $stokAwal = $request->input('total_stok', 0);

        BahanBaku::create([
            'kode' => $this->generateKode('K01'),
            'nama' => $request->nama,
            'harga' => $request->input('harga', 0),
            'qty' => $stokAwal, // Menyimpan input total_stok ke kolom qty
            'stok' => $stokAwal,
        ]);

        return redirect()->route('dashboard.master.bahan-baku.index')
            ->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        if (!$this->canManage()) {
            abort(403, 'Anda tidak memiliki akses untuk menambah data.');
        }

        $user = Auth::user();

        $item = BahanBaku::findOrFail($id);

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('bahan_baku')->ignore($item->id)->whereNull('deleted_at'),
            ],
            'harga' => 'nullable|numeric|min:0',
            'total_stok' => 'nullable|numeric|min:0', // Menangkap input total_stok saat update
        ]);

        $data = [
            'nama' => $request->nama,
            'harga' => $request->input('harga', 0),
            'qty' => $request->input('total_stok', $item->qty), // Update qty
        ];



        $item->update($data);

        return redirect()
            ->route('dashboard.master.bahan-baku.index')
            ->with('success', 'Bahan baku berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (!$this->canManage()) {
            abort(403, 'Anda tidak memiliki akses untuk menambah data.');
        }

        $user = Auth::user();
        $item = BahanBaku::findOrFail($id);

        $item->delete();

        return redirect()->route('dashboard.master.bahan-baku.index')
            ->with('success', 'Bahan baku berhasil dihapus.');
    }
    
    public function generateKodeAjax($kitchenId = null)
    {
        return response()->json(['kode' => $this->generateKode('K01')]);
    }

    // Fungsi bantuan untuk cek role
    private function canManage()
    {
        $user = Auth::user();
        // Pastikan user memiliki salah satu dari role ini
        return $user->hasAnyRole(['superadmin', 'operatorkoperasi', 'operatorDapur', 'superadminDapur']);
    }
}