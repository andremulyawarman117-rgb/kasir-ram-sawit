<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Pemeriksaan extends Model
{
    use Auditable, PerRam;

    protected $table = 'pemeriksaan';
    protected $guarded = [];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function pemeriksa()
    {
        return $this->belongsTo(User::class, 'pemeriksa_id');
    }
}
