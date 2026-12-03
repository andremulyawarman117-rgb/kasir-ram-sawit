<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Ganti password milik sendiri (semua peran, termasuk admin platform). */
class AkunController extends Controller
{
    public function edit()
    {
        return view('akun.password');
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'password_lama' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        $r->user()->update(['password' => $d['password']]);

        return redirect()->route('akun.edit')->with('ok', 'Password diganti.');
    }
}
