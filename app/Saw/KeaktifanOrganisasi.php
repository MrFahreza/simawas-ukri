<?php

namespace App\Saw;

use App\Support\PyRound;

final class KeaktifanOrganisasi
{
    /**
     * @param  array<string, float|int|string|null>  $indikator
     */
    public static function hitung(array $indikator): float
    {
        $skor = 0.0;
        foreach (config('saw.bobot_keaktifan_organisasi') as $kolom => $bobot) {
            $skor += $bobot * (float) ($indikator[$kolom] ?? 0);
        }

        return PyRound::round($skor, 2);
    }
}
