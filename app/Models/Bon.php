<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Bon extends Model
{
    use Auditable, PerRam;

    protected $table = 'bon';
    protected $guarded = [];
    protected $casts = ['diproses_at' => 'datetime'];

    public function petani()
    {
        return $this->belongsTo(Petani::class);
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
