<?php

namespace App\Saw;

enum JalurPerhitungan: string
{
    case Manual = 'manual';
    case Terjadwal = 'terjadwal';
    case Tunggal = 'tunggal';

    public function simpanNormalisasi(): bool
    {
        return $this === self::Manual;
    }
}
