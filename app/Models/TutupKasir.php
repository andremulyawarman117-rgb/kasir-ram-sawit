<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class TutupKasir extends Model
{
    use Auditable, PerRam;

    protected $table = 'tutup_kasir';
    protected $guarded = [];
    protected $casts = ['direview_at' => 'datetime'];

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function peninjau()
    {
        return $this->belongsTo(User::class, 'direview_oleh');
    }

    /**
     * Hitung kas yang seharusnya ada di laci pada tanggal tutup.
     * Yang dihitung: nota tunai sah + bon cair yang belum pernah masuk tutup kasir manapun
     * (sampai tanggal tersebut), jadi kalau ada hari yang kelewat, otomatis terbawa.
     */
    public static function hitungHarian(string $tanggal): array
    {
        $tunai = (int) Pembayaran::where('status', 'sah')->where('metode', 'tunai')
            ->whereNull('tutup_kasir_id')->where('tanggal', '<=', $tanggal)->sum('total_dibayar');

        $bonCair = (int) Bon::where('jenis', 'pinjam')->where('status', 'disetujui')
            ->whereNull('tutup_kasir_id')->whereDate('diproses_at', '<=', $tanggal)->sum('jumlah');

        $terakhir = static::where('tanggal', '<', $tanggal)->orderByDesc('tanggal')->first();

        return [
            'tunai_keluar' => $tunai,
            'bon_cair' => $bonCair,
            'saldo_awal_otomatis' => $terakhir ? ($terakhir->kas_fisik - $terakhir->setoran) : null,
        ];
    }
}
