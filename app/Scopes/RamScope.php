<?php

namespace App\Scopes;

use App\Support\RamAktif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Semua query model berikut otomatis ditambah "WHERE ram_id = <ram aktif>".
 * Gagal-aman: kalau tidak ada ram aktif, hasilnya KOSONG (bukan data semua ram).
 */
class RamScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = RamAktif::id();

        if ($id === null) {
            $builder->whereRaw('1 = 0');
            return;
        }

        $builder->where($model->getTable() . '.ram_id', $id);
    }
}
