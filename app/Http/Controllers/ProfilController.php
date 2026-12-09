<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        return view('profil.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email,' . $user->id],
            'no_wa' => ['nullable', 'string', 'max:20'],
            'password_lama' => ['nullable', 'required_with:password_baru', 'string'],
            'password_baru' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required_with' => 'Kata sandi saat ini wajib diisi jika ingin mengganti kata sandi.',
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! empty($data['password_baru'])) {
            if (! Hash::check($data['password_lama'], $user->password)) {
                return back()->withErrors(['password_lama' => 'Kata sandi saat ini tidak sesuai.']);
            }
            $user->password = Hash::make($data['password_baru']);
        }

        $nilaiLama = $user->only(['name', 'email', 'no_wa']);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->no_wa = ! empty($data['no_wa']) ? WhatsappService::formatNomorWa($data['no_wa']) : null;
        $user->save();

        AuditLogService::record(
            'users',
            $user->id,
            'UPDATE_PROFIL',
            $nilaiLama,
            $user->only(['name', 'email', 'no_wa']),
            'Pembaruan profil akun / nomor WhatsApp / kata sandi pengurus'
        );

        return redirect()->route('profil.edit')
            ->with('success', 'Profil akun berhasil diperbarui.');
    }
}