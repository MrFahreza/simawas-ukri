<?php

namespace App\Saw;

use App\Support\PyRound;

final class SawCalculator
{
    /**
     * @param  array<string, array{label: string, bobot: float, rating: list<array{0: float|int, 1: int}>}>  $kriteria
     */
    public function __construct(
        private readonly array $kriteria,
        private readonly float $skalaMaksimum,
        private readonly int $ratingMinimum,
    ) {}

    public static function dariKonfigurasi(): self
    {
        return new self(
            config('saw.kriteria'),
            (float) config('saw.skala_maksimum'),
            (int) config('saw.rating_minimum'),
        );
    }

    public function rating(string $kunciKriteria, float $nilai): int
    {
        foreach ($this->kriteria[$kunciKriteria]['rating'] as [$batas, $rating]) {
            if ($nilai >= $batas) {
                return $rating;
            }
        }

        return $this->ratingMinimum;
    }

    /**
     * @param  list<array{id: int, nilai: array<string, float>}>  $alternatif
     * @return list<array<string, mixed>> hasil dalam urutan masukan
     */
    public function hitung(array $alternatif): array
    {
        $baris = [];
        foreach ($alternatif as $item) {
            $rating = [];
            foreach ($this->kriteria as $kunci => $_) {
                $rating[$kunci] = $this->rating($kunci, (float) $item['nilai'][$kunci]);
            }
            $baris[] = ['id' => $item['id'], 'rating' => $rating];
        }

        $maksimum = [];
        foreach ($this->kriteria as $kunci => $_) {
            $maksimum[$kunci] = max(array_column(array_column($baris, 'rating'), $kunci));
        }

        foreach ($baris as &$item) {
            $skorSaw = 0.0;
            $skorStandar = 0.0;
            $normalisasi = [];
            foreach ($this->kriteria as $kunci => $definisi) {
                $relatif = $item['rating'][$kunci] / $maksimum[$kunci];
                $standar = $item['rating'][$kunci] / $this->skalaMaksimum;
                $skorSaw += $relatif * $definisi['bobot'];
                $skorStandar += $standar * $definisi['bobot'];
                $normalisasi[$kunci] = PyRound::round($relatif, 3);
            }
            $item['normalisasi'] = $normalisasi;
            $item['skor_standar_mentah'] = $skorStandar;
            $item['skor_saw'] = PyRound::round($skorSaw, 4);
            $item['skor_standar'] = PyRound::round($skorStandar, 4);
        }
        unset($item);

        $urutSaw = $baris;
        usort($urutSaw, fn ($a, $b) => $b['skor_saw'] <=> $a['skor_saw']);
        $rankingSaw = [];
        foreach ($urutSaw as $posisi => $item) {
            $rankingSaw[$item['id']] = $posisi + 1;
        }

        $urutStandar = $baris;
        usort($urutStandar, fn ($a, $b) => $b['skor_standar'] <=> $a['skor_standar']);
        $rankingStandar = [];
        foreach ($urutStandar as $posisi => $item) {
            $rankingStandar[$item['id']] = $posisi + 1;
        }

        foreach ($baris as &$item) {
            $item['ranking_saw'] = $rankingSaw[$item['id']];
            $item['ranking_standar'] = $rankingStandar[$item['id']];
        }
        unset($item);

        return $baris;
    }

    /**
     * @param  array<string, int>  $rating
     * @param  array<string, int>  $ratingLemahMaksimum
     * @return list<string>
     */
    public function kriteriaLemah(array $rating, array $ratingLemahMaksimum): array
    {
        $lemah = [];
        foreach ($this->kriteria as $kunci => $definisi) {
            if ($rating[$kunci] <= $ratingLemahMaksimum[$kunci]) {
                $lemah[] = $definisi['label'];
            }
        }

        return $lemah;
    }
}
