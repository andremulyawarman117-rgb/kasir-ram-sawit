<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Petani;
use Illuminate\Http\Request;

class PetaniController extends Controller
{
    private function aturan(): array
    {
        return [
            'nama' => 'required|string|max:100',
            'tipe' => 'required|in:petani,pengepul',
            'telepon' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:500',
            'batas_bon' => 'nullable|integer|min:0',
            'aktif' => 'nullable|boolean',
        ];
    }

    public function index(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $data = Petani::query()
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('nama', 'like', "%$q%")->orWhere('kode', 'like', "%$q%")))
            ->orderBy('nama')->paginate(20)->withQueryString();

        return view('petani.index', compact('data', 'q'));
    }

    public function create()
    {
        return view('petani.form', ['petani' => new Petani(['tipe' => 'petani', 'aktif' => true, 'batas_bon' => Pengaturan::ambil('batas_bon_default')])]);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->aturan());
        $d['kode'] = Petani::buatKode();
        $d['aktif'] = $r->boolean('aktif', true);
        // Hanya pemilik yang boleh mengatur batas bon
        $d['batas_bon'] = $r->user()->hasRole('owner') ? (int) ($d['batas_bon'] ?? 0) : Pengaturan::ambil('batas_bon_default');

        $p = Petani::create($d);
        return redirect()->route('petani.show', $p)->with('ok', "Petani {$p->nama} ({$p->kode}) disimpan.");
    }

    public function show(Petani $petani)
    {
        $petani->load('kendaraan');
        $tikets = $petani->tikets()->latest('id')->limit(15)->get();
        $bons = $petani->bons()->with('pengaju')->latest('id')->limit(30)->get();
        return view('petani.show', compact('petani', 'tikets', 'bons'));
    }

    public function edit(Petani $petani)
    {
        return view('petani.form', compact('petani'));
    }

    public function update(Request $r, Petani $petani)
    {
        $d = $r->validate($this->aturan());
        $d['aktif'] = $r->boolean('aktif');
        if ($r->user()->hasRole('owner')) {
            $d['batas_bon'] = (int) ($d['batas_bon'] ?? 0);
        } else {
            unset($d['batas_bon']);
        }
        $petani->update($d);
        return redirect()->route('petani.show', $petani)->with('ok', 'Data petani diperbarui.');
    }
}
