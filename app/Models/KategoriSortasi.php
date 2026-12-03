<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class KategoriSortasi extends Model
{
    use Auditable, PerRam;

    protected $table = 'kategori_sortasi';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];

    /** Kategori awal untuk ram baru. ANGKA INI HANYA CONTOH: pemilik wajib menyesuaikan dengan kebijakan ram / Pergub. */
    public const CONTOH = [
        ['Buah mentah', 3, 'Buah belum matang / fraksi 0-1'],
        ['Buah busuk / lewat matang', 3, null],
        ['Tangkai panjang', 1, 'Tangkai melebihi batas'],
        ['Sampah / tanah berlebih', 2, null],
        ['Tandan kosong', 5, 'Tandan kosong dilarang'],
        ['Berat tandan di bawah minimal', 2, null],
    ];
}
