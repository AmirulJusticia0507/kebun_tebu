<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();

        return Inertia::render('Dashboard/Users/Index', [
            'user' => $currentUser,
            'users' => User::with('assignedBlocks', 'roles')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,field_officer',
            'phone_number' => 'nullable|string|max:20',
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            // Laravel no longer authenticates passwords; Keycloak owns credentials.
            'password' => bin2hex(random_bytes(32)),
            'role' => $validated['role'],
            'phone_number' => $validated['phone_number'] ?? null,
        ]);

        $newUser->assignRole($validated['role']);

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna dibuat. Pengguna harus mendaftar di Keycloak memakai email terverifikasi yang sama; role yang ditetapkan di sini akan dipertahankan.');
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => "required|email|unique:users,email,{$user->id}",
            'role' => 'required|in:admin,field_officer',
            'phone_number' => 'nullable|string|max:20',
        ]);

        if ($user->role === 'admin'
            && $validated['role'] !== 'admin'
            && User::where('role', 'admin')->count() === 1) {
            return back()->with('error', 'Admin terakhir tidak dapat diubah menjadi petugas.');
        }

        $user->update($validated);
        $user->syncRoles([$validated['role']]);

        return redirect()->route('admin.users.index')->with('success', 'Data petugas berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() === 1) {
            return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Petugas berhasil dihapus.');
    }
}
