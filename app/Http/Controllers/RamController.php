<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Petani;
use App\Models\Ram;
use App\Models\TiketTimbang;
use App\Models\User;
use App\Services\RamBaru;
use App\Support\RamAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Khusus admin platform. Hanya mengelola ram (daftar, tambah, ubah, aktif/nonaktif, reset password pengguna).
 * Sengaja TIDAK menampilkan isi transaksi, petani, atau nota milik ram: hanya angka ringkas.
 */
class RamController extends Controller
{
    private function aturanRam(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'alamat' => 'nullable|string|max:500',
            'telepon' => 'nullable|string|max:30',
            'zona_waktu' => ['required', Rule::in(array_keys(Ram::ZONA))],
        ];
    }

    public function index()
    {
        $data = Ram::orderBy('nama')->get();

        $pengguna = User::whereNotNull('ram_id')->selectRaw('ram_id, count(*) as n')->groupBy('ram_id')->pluck('n', 'ram_id');
        $petani = Petani::withoutGlobalScopes()->selectRaw('ram_id, count(*) as n')->groupBy('ram_id')->pluck('n', 'ram_id');
        $nota = Pembayaran::withoutGlobalScopes()->where('status', 'sah')->selectRaw('ram_id, count(*) as n, max(dibayar_at) as terakhir')->groupBy('ram_id')->get()->keyBy('ram_id');

        return view('admin.ram.index', compact('data', 'pengguna', 'petani', 'nota'));
    }

    public function create()
    {
        return view('admin.ram.form', ['ram' => new Ram(['zona_waktu' => 'Asia/Jakarta', 'aktif' => true])]);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->aturanRam() + [
            'owner_nama' => 'required|string|max:100',
            'owner_email' => 'required|email|unique:users,email',
            'owner_password' => 'required|string|min:8',
        ]);

        $ram = RamBaru::buat(
            collect($d)->only(['nama', 'alamat', 'telepon', 'zona_waktu'])->all(),
            ['name' => $d['owner_nama'], 'email' => $d['owner_email'], 'password' => $d['owner_password']],
        );

        return redirect()->route('admin.ram.show', $ram)->with('ok', "Ram {$ram->nama} ({$ram->kode}) dibuat. Berikan email & password pemilik kepada pemilik ram.");
    }

    public function show(Ram $ram)
    {
        $users = User::where('ram_id', $ram->id)->orderBy('role')->orderBy('name')->get();

        $ringkas = [
            'petani' => Petani::withoutGlobalScopes()->where('ram_id', $ram->id)->count(),
            'tiket' => TiketTimbang::withoutGlobalScopes()->where('ram_id', $ram->id)->count(),
            'nota' => Pembayaran::withoutGlobalScopes()->where('ram_id', $ram->id)->where('status', 'sah')->count(),
        ];

        return view('admin.ram.show', compact('ram', 'users', 'ringkas'));
    }

    public function edit(Ram $ram)
    {
        return view('admin.ram.form', compact('ram'));
    }

    public function update(Request $r, Ram $ram)
    {
        $d = $r->validate($this->aturanRam());
        $d['aktif'] = $r->boolean('aktif');

        $ram->update($d);

        return redirect()->route('admin.ram.show', $ram)->with('ok', 'Data ram diperbarui' . ($d['aktif'] ? '.' : ' dan DINONAKTIFKAN: semua penggunanya tidak bisa masuk.'));
    }

    /** Reset password pengguna ram (misalnya pemilik lupa password). */
    public function resetPassword(Request $r, Ram $ram, User $user)
    {
        abort_unless($user->ram_id === $ram->id, 404);

        $d = $r->validate(['password' => 'required|string|min:8']);

        // Dicatat di log audit ram itu, supaya pemilik bisa melihat bahwa password diubah oleh admin platform.
        RamAktif::sebagai($ram->id, fn () => $user->update(['password' => $d['password']]));

        return back()->with('ok', "Password {$user->name} diganti.");
    }
}
