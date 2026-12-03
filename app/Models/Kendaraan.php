<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Kendaraan extends Model
{
    use Auditable, PerRam;

    protected $table = 'kendaraan';
    protected $guarded = [];

    public function petani()
    {
        return $this->belongsTo(Petani::class);
    }
}
