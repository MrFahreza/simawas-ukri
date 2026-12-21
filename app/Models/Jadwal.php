<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = ['nama_periode', 'jalankan_pada', 'selesai'];

    protected function casts(): array
    {
        return [
            'jalankan_pada' => 'datetime',
            'selesai' => 'boolean',
        ];
    }
}
