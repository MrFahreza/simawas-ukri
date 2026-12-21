<?php

return [
    'skala_maksimum' => 5.0,

    'ambang_peringatan' => 0.7,

    'kriteria' => [
        'c1' => [
            'label' => 'Keaktifan Organisasi',
            'kolom' => 'keaktifan_organisasi',
            'bobot' => 0.25,
            'rating' => [[5, 5], [3, 4], [2, 3], [1, 2]],
        ],
        'c2' => [
            'label' => 'IPK',
            'kolom' => 'ipk',
            'bobot' => 0.35,
            'rating' => [[4, 5], [2.75, 4], [2, 3], [1, 2]],
        ],
        'c3' => [
            'label' => 'Persentase Kehadiran',
            'kolom' => 'persentase_kehadiran',
            'bobot' => 0.40,
            'rating' => [[1.0, 5], [0.85, 4], [0.75, 3], [0.60, 2]],
        ],
    ],

    'rating_minimum' => 1,

    'bobot_keaktifan_organisasi' => [
        'jabatan_struktur' => 0.2,
        'keterlibatan_program_kerja' => 0.45,
        'penilaian_kinerja' => 0.15,
        'keikutsertaan_lomba' => 0.2,
    ],

    'rating_lemah_maksimum' => [
        'manual' => ['c1' => 3, 'c2' => 3, 'c3' => 2],
        'terjadwal' => ['c1' => 3, 'c2' => 4, 'c3' => 2],
        'tunggal' => ['c1' => 2, 'c2' => 3, 'c3' => 2],
    ],
];
