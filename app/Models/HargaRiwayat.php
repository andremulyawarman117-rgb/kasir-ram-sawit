<?php

namespace App\Models;

use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class HargaRiwayat extends Model
{
    use PerRam;

    protected $table = 'harga_riwayat';
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
