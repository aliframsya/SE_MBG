<?php

namespace App\Http\Controllers;

use App\Models\Menu;

use App\Models\BahanBaku;
use App\Models\RecipeBahanBaku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index()
    {
        $menus = Menu::with([
            'recipes' => function ($q) {
                $q->withCount('submissionDetails');
            }
        ])->paginate(10);

        $bahanBaku = BahanBaku::all();

        // Pastikan nama view ini benar ada di folder resources/views/setup/createmenu.blade.php
        return view('setup.createmenu', compact(
            'menus',
            'bahanBaku',
        ));

    }

    public function store(Request $request)
    {
        $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'bahan_baku_id' => 'required|array|min:1',
            'bahan_baku_id.*' => 'exists:bahan_baku,id',
        ]);

        foreach ($request->bahan_baku_id as $bahanId) {
            $exists = RecipeBahanBaku::where([
                'menu_id' => $request->menu_id,
                'bahan_baku_id' => $bahanId,
            ])->exists();

            if ($exists) {
                return back()->withErrors('Bahan yang sama tidak boleh dobel dalam satu resep');
            }
        }

        foreach ($request->bahan_baku_id as $i => $bahanId) {
            RecipeBahanBaku::create([
                'menu_id' => $request->menu_id,
                'bahan_baku_id' => $bahanId,
            ]);
        }

        return redirect()
            ->route('recipe.index')
            ->with('success', 'Resep berhasil disimpan');
    }


    public function update(Request $request, $menuId)
    {
        $request->validate([
            'bahan_baku_id' => 'required|array|min:1',
            // 'jumlah' => 'required|array|min:1',
        ]);

        $existingIds = [];

        foreach ($request->bahan_baku_id as $i => $bahanId) {
            $rowId = $request->row_id[$i] ?? null;

            if ($rowId) {
                $recipe = RecipeBahanBaku::where('id', $rowId)->firstOrFail();

                if ($recipe->submissionDetails()->exists()) {
                    return back()->withErrors("Bahan '{$recipe->bahan_baku->nama}' tidak bisa diubah karena sudah masuk dalam data Submission.");
                }

                $recipe->update([
                    'bahan_baku_id' => $bahanId,
                    // 'jumlah' => $request->jumlah[$i],
                ]);

                $existingIds[] = $rowId;
            } else {
                $new = RecipeBahanBaku::create([
                    'menu_id' => $menuId,
                    'bahan_baku_id' => $bahanId,
                ]);

                $existingIds[] = $new->id;
            }
        }

        RecipeBahanBaku::where('menu_id', $menuId)
            ->whereNotIn('id', $existingIds)
            ->delete();

        return redirect()
            ->route('recipe.index')
            ->with('success', 'Resep berhasil diperbarui');
    }

    public function destroy($menuId)
    {
        $used = RecipeBahanBaku::where('menu_id', $menuId)
            ->whereHas('submissionDetails')
            ->exists();

        if ($used) {
            return back()->withErrors('Resep sudah digunakan di submission');
        }

        RecipeBahanBaku::where('menu_id', $menuId)->delete();

        return back()->with('success', 'Resep berhasil dihapus');
    }





    public function show($menuId)
    {
        $recipes = RecipeBahanBaku::with(['bahan_baku'])
            ->where('menu_id', $menuId)
            ->whereHas('bahan_baku')
            ->join('bahan_baku', 'bahan_baku.id', '=', 'recipe_bahan_baku.bahan_baku_id')
            ->orderBy('bahan_baku.nama', 'asc')
            ->select('recipe_bahan_baku.*')
            ->get();


        abort_if($recipes->isEmpty(), 404);

        return view('recipe.show', compact('recipes'));
    }



    public function getRecipeDetail($menuId)
    {
        return RecipeBahanBaku::with(['bahan_baku', 'menu'])
            ->join('bahan_baku', 'bahan_baku.id', '=', 'recipe_bahan_baku.bahan_baku_id')
            ->where('recipe_bahan_baku.menu_id', $menuId)
            ->orderBy('bahan_baku.nama', 'asc')
            ->select('recipe_bahan_baku.*')
            ->get();
    }


    public function getMenus()
    {
        return response()->json(
            Menu::select('id', 'nama')
                ->orderBy('nama', 'asc')
                ->get()
        );
    }




    public function getBahanDetail($id)
    {
        $bahan = BahanBaku::select('id', 'nama')->findOrFail($id);

        return response()->json([
            'id' => $bahan->id,
            'nama' => $bahan->nama,

        ]);
    }

    public function getBahan()
    {
        // Hanya ambil id dan nama (harga dihapus sesuai permintaan sebelumnya)
        $bahanBaku = BahanBaku::select('id', 'nama')
            ->orderBy('nama', 'asc')
            ->get();

        return response()->json($bahanBaku);
    }

    public function duplicate(Request $request)
    {
        $request->validate([
            'original_menu_id' => 'required|exists:menus,id',
            'new_menu_name' => 'required|string|max:255',
        ]);

        $sourceMenu = Menu::where('id', $request->original_menu_id)->firstOrFail();

        // Cegah nama dobel
        $exists = Menu::where('nama', $request->new_menu_name)->exists();

        if ($exists) {
            return back()->withErrors('Nama menu sudah digunakan di dapur ini.');
        }

        $sourceRecipes = RecipeBahanBaku::where('menu_id', $sourceMenu->id)->get();

        if ($sourceRecipes->isEmpty()) {
            return back()->withErrors('Menu sumber tidak memiliki resep.');
        }

        DB::transaction(function () use ($sourceMenu, $sourceRecipes, $request) {
            $newKode = Menu::generateUniqueKode('K01', true);
            // 1️⃣ Buat MENU BARU di dapur tujuan (MASTER DAPUR)
            $newMenu = Menu::create([
                'kode' => $newKode,
                'nama' => $request->new_menu_name,
            ]);

            // 2️⃣ Copy semua resep
            foreach ($sourceRecipes as $recipe) {
                RecipeBahanBaku::create([
                    'menu_id' => $newMenu->id,
                    'bahan_baku_id' => $recipe->bahan_baku_id,
                ]);
            }
        });


        return redirect()
            ->route('recipe.index')
            ->with('success', 'Menu berhasil diduplikasi');
    }

    private function generateMenuKode(): string
    {
        $lastKode = Menu::withTrashed()
            ->orderBy('id', 'desc')
            ->value('kode');

        if (!$lastKode) {
            return 'MNDPR0100001';
        }

        $number = (int) substr($lastKode, -7) + 1;

        return 'MNDPR01' . str_pad($number, 7, '0', STR_PAD_LEFT);
    }


}
