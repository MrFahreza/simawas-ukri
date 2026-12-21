<?php

namespace App\Support;

final class PyRound
{
    public static function round(float $nilai, int $presisi): float
    {
        return (float) sprintf("%.{$presisi}f", $nilai);
    }
}
