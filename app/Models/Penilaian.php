<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penilaian extends Model
{
    use HasFactory;

    protected $table = 'penilaian';

    protected $fillable = [
        'mahasiswa_id',
        'jabatan_struktur',
        'keterlibatan_program_kerja',
        'penilaian_kinerja',
        'keikutsertaan_lomba',
        'keaktifan_organisasi',
        'ipk',
        'persentase_kehadiran',
    ];

    protected function casts(): array
    {
        return [
            'jabatan_struktur' => 'float',
            'keterlibatan_program_kerja' => 'float',
            'penilaian_kinerja' => 'float',
            'keikutsertaan_lomba' => 'float',
            'keaktifan_organisasi' => 'float',
            'ipk' => 'float',
            'persentase_kehadiran' => 'float',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
