<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'user'     => ['required', 'string'],
            'password' => ['required'],
        ], [
            'user.required'     => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $credentials = [
            'user'     => $request->user,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (Auth::user()->status_user === 'disabled') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'user' => 'Akun Anda telah dinonaktifkan. Hubungi administrator.',
                ])->onlyInput('user');
            }

            if (Auth::user()->role === 'admin') {
                return redirect('/admin/dashboard');
            }

            return redirect('/viewer/monitoring');
        }

        return back()->withErrors([
            'user' => 'Username atau password salah.',
        ])->onlyInput('user');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    // ─────────────────────────────────────────────
    // Ganti Password (Admin — redirect ke halaman)
    // ─────────────────────────────────────────────

    public function showChangePassword()
    {
        return view('auth.password-change');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required'     => 'Password baru wajib diisi.',
            'new_password.min'          => 'Password baru minimal 8 karakter.',
            'new_password.confirmed'    => 'Konfirmasi password tidak cocok.',
        ]);

        $user = Auth::user();

        // Verifikasi password lama
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini tidak sesuai.',
            ])->withInput();
        }

        // Password baru tidak boleh sama dengan yang lama
        if (Hash::check($request->new_password, $user->password)) {
            return back()->withErrors([
                'new_password' => 'Password baru tidak boleh sama dengan password saat ini.',
            ])->withInput();
        }

        // Simpan password baru langsung via DB
        DB::table('users')
            ->where('id', Auth::id())
            ->update(['password' => Hash::make($request->new_password)]);

        // Logout lalu ke halaman login
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Password berhasil diubah. Silakan login kembali.');
    }

    // ─────────────────────────────────────────────
    // Ganti Password (Viewer — response JSON untuk modal)
    // ─────────────────────────────────────────────

    public function viewerChangePassword(Request $request)
    {
        $validator = validator($request->all(), [
            'current_password' => ['required'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required'     => 'Password baru wajib diisi.',
            'new_password.min'          => 'Password baru minimal 8 karakter.',
            'new_password.confirmed'    => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();

        // Verifikasi password lama
        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'errors'  => ['current_password' => ['Password saat ini tidak sesuai.']],
            ], 422);
        }

        // Password baru tidak boleh sama dengan yang lama
        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'success' => false,
                'errors'  => ['new_password' => ['Password baru tidak boleh sama dengan password saat ini.']],
            ], 422);
        }

        // Simpan password baru langsung via DB
        DB::table('users')
            ->where('id', Auth::id())
            ->update(['password' => Hash::make($request->new_password)]);

        // Logout lalu redirect ke login
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success'  => true,
            'message'  => 'Password berhasil diubah. Silakan login kembali.',
            'redirect' => route('login'),
        ]);
    }
}
