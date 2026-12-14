<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    /**
     * Token "Ingat saya" ikut diganti, dan sesi di perangkat lain berakhir karena hash password berubah
     * (middleware AuthenticateSession).
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password_baru');
        $user->wajib_ganti_password = false;
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();

        return redirect()->route('profil.show')->with('sukses', 'Password berhasil diganti. Perangkat lain yang memakai akun ini harus login ulang.');
    }
}
