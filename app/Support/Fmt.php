<?php

namespace App\Support;

use Carbon\Carbon;

class Fmt
{
    public static function rp($n): string
    {
        $n = (int) $n;
        return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }

    public static function kg($n): string
    {
        return number_format((int) $n, 0, ',', '.') . ' kg';
    }

    public static function num($n, int $dec = 0): string
    {
        return number_format((float) $n, $dec, ',', '.');
    }

    public static function tgl($d, string $format = 'd M Y'): string
    {
        if (!$d) return '-';
        return Carbon::parse($d)->locale('id')->translatedFormat($format);
    }

    public static function jam($d): string
    {
        return $d ? Carbon::parse($d)->format('H:i') : '-';
    }
}
