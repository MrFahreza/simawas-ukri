<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function api(int $kode, string $pesan, array $tambahan = []): JsonResponse
    {
        return response()->json(['code' => $kode, 'message' => $pesan] + $tambahan, $kode);
    }
}
