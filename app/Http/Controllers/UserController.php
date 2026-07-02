<?php

namespace App\Http\Controllers;

use App\Models\User;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule; // Tambahkan ini untuk validasi update unique

class UserController extends Controller
{
    // 1. TAMPILKAN HALAMAN USER
    public function index(Request $request)
    {
        $query = User::with(['roles']);
    
        // SEARCH BY NAME (case insensitive)
        if ($request->filled('search')) {
            $search = strtolower($request->search);
    
            $query->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"]);
        }
    
        // FILTER BY ROLE
        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }
    
        $users = $query->paginate(10)->withQueryString();
    
        $roles = Role::all();
    
        return view('setup.user', compact('users', 'roles'));
    }

    // 2. SIMPAN USER BARU
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',

            // Validasi apakah role ada di tabel roles
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $request->name, // PERBAIKAN: Gunakan 'name' bukan 'nama'
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Assign Role (Spatie)
        $user->assignRole($request->role);



        return back()->with('success', 'User berhasil ditambahkan.');
    }

    // 3. UPDATE USER
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            // Validasi unique email kecuali punya user ini sendiri
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:6',

            'role' => 'required|exists:roles,name',
        ]);

        $userData = [
            'name' => $request->name, // PERBAIKAN: Gunakan 'name' bukan 'nama'
            'email' => $request->email,
        ];

        // Hanya update password jika diisi
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        // Update Role (Ganti role lama dengan yang baru)
        $user->syncRoles([$request->role]);



        return back()->with('success', 'User berhasil diperbarui!');
    }

    // 4. HAPUS USER
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Superadmin tidak boleh dihapus
        if ($user->hasRole('superadmin')) {
            return back()->with('error', 'Superadmin tidak dapat dihapus.');
        }

        // User tidak boleh menghapus dirinya sendiri
        if (Auth::id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return back()->with('success', 'User berhasil dihapus!');
    }

    // Function Approve
    public function approve($id)
    {
        $user = User::findOrFail($id);

        // PENCEGAHAN: Jika status bukan 'menunggu', tolak aksi ini
        if ($user->status !== 'menunggu') {
            return back()->with('error', 'User sudah diproses (Disetujui/Ditolak) dan tidak dapat diubah.');
        }

        $user->update(['status' => 'disetujui']);

        return back()->with('success', 'User berhasil disetujui');
    }

    // Function Reject
    public function reject($id)
    {
        $user = User::findOrFail($id);

        // PENCEGAHAN: Jika status bukan 'menunggu', tolak aksi ini
        if ($user->status !== 'menunggu') {
            return back()->with('error', 'User sudah diproses (Disetujui/Ditolak) dan tidak dapat diubah.');
        }

        $user->update(['status' => 'ditolak']);

        return back()->with('success', 'User telah ditolak.');
    }
}