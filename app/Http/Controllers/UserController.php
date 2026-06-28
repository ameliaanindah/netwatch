<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function create()
    {
        $users = User::orderBy('created_at', 'desc')->get();
        return view('admin.user.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'user'     => ['required', 'string', 'max:20', 'unique:users,user'],
            'role'     => ['required', 'in:admin,viewer'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            // Nama
            'name.required'      => 'Nama Lengkap wajib diisi.',

            // Username
            'user.required'      => 'Username wajib diisi.',
            // UBAH: pesan dua baris — baris kedua info tambahan
            'user.unique'        => 'Username sudah terdaftar. User tidak tersimpan.',

            // Role
            'role.required'      => 'Role wajib dipilih.',

            // Password
            'password.required'  => 'Password wajib diisi.',
            // UBAH: pesan min 8 karakter
            'password.min'       => 'Password minimal 8 karakter.',
            // UBAH: pesan konfirmasi tidak cocok
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name'        => $request->name,
            'user'        => $request->user,
            'role'        => $request->role,
            'status_user' => 'enabled',
            'password'    => Hash::make($request->password),
        ]);

        return redirect()->route('admin.user.create')
                         ->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'user'     => ['required', 'string', 'max:20', 'unique:users,user,' . $user->id],
            'role'     => ['required', 'in:admin,viewer'],
            'password' => ['nullable', 'string', Password::min(8)],
        ], [
            'name.required' => 'Nama Lengkap wajib diisi.',
            'user.required' => 'Username wajib diisi.',
            'user.unique'   => 'Username sudah digunakan user lain.',
            'role.required' => 'Role wajib dipilih.',
            // UBAH: tambah pesan min password di update juga
            'password.min'  => 'Password minimal 8 karakter.',
        ]);

        $user->name = $request->name;
        $user->user = $request->user;
        $user->role = $request->role;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json(['success' => true, 'message' => 'User berhasil diperbarui.']);
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat mengubah status akun sendiri.'
            ], 403);
        }

        $user->status_user = $user->status_user === 'enabled' ? 'disabled' : 'enabled';
        $user->save();

        return response()->json([
            'success' => true,
            'status'  => $user->status_user,
            'message' => 'Status user berhasil diubah.'
        ]);
    }

    public function exportCsv()
    {
        $users = User::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_user_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($users) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Nama', 'Username', 'Role', 'Status', 'Dibuat']);
            foreach ($users as $i => $user) {
                fputcsv($file, [
                    $i + 1,
                    $user->name,
                    $user->user,
                    $user->role,
                    $user->status_user,
                    $user->created_at->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSql()
    {
        $users = User::orderBy('created_at', 'desc')->get();

        $lines   = [];
        $lines[] = "-- Export Data User";
        $lines[] = "-- Generated: " . now()->toDateTimeString();
        $lines[] = "-- NetWatch v1.0.0";
        $lines[] = "";
        $lines[] = "INSERT INTO users (name, user, role, status_user, created_at) VALUES";

        $rows = [];
        foreach ($users as $user) {
            $name      = addslashes($user->name);
            $username  = addslashes($user->user);
            $role      = addslashes($user->role);
            $status    = addslashes($user->status_user);
            $createdAt = $user->created_at->format('Y-m-d H:i:s');
            $rows[]    = "('{$name}', '{$username}', '{$role}', '{$status}', '{$createdAt}')";
        }

        $lines[] = implode(",\n", $rows) . ";";

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => 'attachment; filename="data_user_' . now()->format('Ymd_His') . '.sql"',
        ]);
    }
}
