<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilPenilaian extends Model
{
    protected $table = 'hasil_penilaian';

    protected $fillable = [
        'mahasiswa_id',
        'c1_normalized',
        'c2_normalized',
        'c3_normalized',
        'skor_akhir_saw',
        'skor_akhir_standar',
        'status',
        'ranking_saw',
        'ranking_standar',
    ];

    protected function casts(): array
    {
        return [
            'c1_normalized' => 'float',
            'c2_normalized' => 'float',
            'c3_normalized' => 'float',
            'skor_akhir_saw' => 'float',
            'skor_akhir_standar' => 'float',
            'ranking_saw' => 'integer',
            'ranking_standar' => 'integer',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
