<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class TabelUnggahan
{
    /**
     * @return array{kolom: list<string>, baris: list<array<string, string|null>>}
     */
    public static function baca(UploadedFile $berkas): array
    {
        $ekstensi = strtolower(pathinfo($berkas->getClientOriginalName(), PATHINFO_EXTENSION));
        if (! in_array($ekstensi, ['xlsx', 'csv'], true)) {
            throw new InvalidArgumentException('Format file tidak didukung. Harap unggah .xlsx atau .csv');
        }

        $reader = IOFactory::createReader($ekstensi === 'csv' ? 'Csv' : 'Xlsx');
        $reader->setReadDataOnly(true);
        $matriks = $reader->load($berkas->getRealPath())->getActiveSheet()->toArray(null, false, false, false);

        $kolom = array_map(fn ($judul) => strtolower(trim((string) $judul)), array_shift($matriks) ?? []);

        $baris = [];
        foreach ($matriks as $sel) {
            $nilai = array_map(self::keTeks(...), array_slice(array_pad($sel, count($kolom), null), 0, count($kolom)));
            if (count(array_filter($nilai, fn ($n) => $n !== null)) === 0) {
                $baris[] = null;

                continue;
            }
            $baris[] = array_combine($kolom, $nilai);
        }

        return ['kolom' => $kolom, 'baris' => $baris];
    }

    private static function keTeks(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }
        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            $nilai = (int) $nilai;
        }
        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
