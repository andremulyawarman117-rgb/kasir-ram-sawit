<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\PerRam;
use Illuminate\Database\Eloquent\Model;

class Sortasi extends Model
{
    use Auditable, PerRam;

    protected $table = 'sortasi';
    protected $guarded = [];

    public function tiket()
    {
        return $this->belongsTo(TiketTimbang::class, 'tiket_timbang_id');
    }

    public function items()
    {
        return $this->hasMany(SortasiItem::class);
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}
