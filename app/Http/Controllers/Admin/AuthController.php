<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\MonitoringController;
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
            $user = Auth::user();

            AuditLog::record(
                action: 'login_berhasil',
                description: "Pengguna berhasil masuk dengan peran '{$user?->role_label}'.",
                targetType: 'Auth',
                actor: $user,
                actorEmail: $user?->email,
                request: $request,
            );

            $defaultRedirect = $user && $user->hasRole(\App\Models\User::ROLE_PIMPINAN)
                ? route('admin.reports.recap')
                : route('admin.reports.index');

            return redirect()->intended($defaultRedirect);
        }

        AuditLog::record(
            action: 'login_gagal',
            description: 'Percobaan login gagal untuk email ' . $credentials['email'] . '.',
            targetType: 'Auth',
            actorEmail: $credentials['email'],
            request: $request,
        );

        $failedCount = AuditLog::where('action', 'login_gagal')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($failedCount >= 3) {
            MonitoringController::notifyWebhook(
                'Peringatan Keamanan Login',
                "Terjadi {$failedCount} kali login gagal dalam 1 jam terakhir (terakhir: {$credentials['email']} dari IP {$request->ip()})."
            );
        }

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

