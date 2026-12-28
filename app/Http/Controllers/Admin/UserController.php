<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('id')->get();
        $roles = User::ROLES;

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'name.required' => 'Nama pengguna harus diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'email.required' => 'Email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'role.required' => 'Pilih peran pengguna.',
            'role.in' => 'Peran tidak valid.',
            'password.required' => 'Password harus diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        AuditLog::record(
            action: 'kelola_pengguna',
            description: "Akun baru '{$newUser->email}' dibuat dengan peran '{$newUser->role_label}'.",
            targetType: 'User',
            targetCode: (string) $newUser->id,
            request: $request,
        );

        return back()->with('sukses', "Akun {$newUser->email} ({$newUser->role_label}) berhasil dibuat.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ], [
            'role.required' => 'Pilih peran baru.',
            'role.in' => 'Peran tidak valid.',
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== User::ROLE_ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        }

        $oldLabel = $user->role_label;
        $user->role = $validated['role'];
        $user->save();

        AuditLog::record(
            action: 'kelola_pengguna',
            description: "Peran akun '{$user->email}' diubah dari '{$oldLabel}' menjadi '{$user->role_label}'.",
            targetType: 'User',
            targetCode: (string) $user->id,
            request: $request,
        );

        return back()->with('sukses', "Peran {$user->email} diperbarui menjadi {$user->role_label}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan.');
        }

        $email = $user->email;
        $id = $user->id;
        $user->delete();

        AuditLog::record(
            action: 'kelola_pengguna',
            description: "Akun '{$email}' dihapus oleh Admin Utama.",
            targetType: 'User',
            targetCode: (string) $id,
            request: $request,
        );

        return back()->with('sukses', "Akun {$email} dihapus.");
    }
}
