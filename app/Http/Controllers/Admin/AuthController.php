<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan form login admin
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.reports.index');
        }

        return view('admin.login');
    }

    /**
     * Proses autentikasi login admin
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password harus diisi.',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            AuditLog::record(
                action: 'login_berhasil',
                description: 'Admin berhasil masuk ke panel pengelola.',
                targetType: 'Auth',
                actor: Auth::user(),
                actorEmail: Auth::user()?->email,
                request: $request,
            );

            return redirect()->intended(route('admin.reports.index'));
        }

        AuditLog::record(
            action: 'login_gagal',
            description: 'Percobaan login gagal untuk email ' . $credentials['email'] . '.',
            targetType: 'Auth',
            actorEmail: $credentials['email'],
            request: $request,
        );

        // Pesan error umum sesuai PRD Section 6.6
        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Email atau password salah.',
        ]);
    }

    /**
     * Proses logout admin
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditLog::record(
                action: 'logout',
                description: 'Admin keluar dari panel pengelola.',
                targetType: 'Auth',
                actor: $user,
                actorEmail: $user->email,
                request: $request,
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}

