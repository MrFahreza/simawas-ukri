<?php

namespace App\Http\Controllers;

use App\Models\HasilPenilaian;
use App\Models\Mahasiswa;
use App\Saw\JalurPerhitungan;
use App\Saw\SawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HasilSawController extends Controller
{
    public function __construct(private readonly SawService $saw) {}

    public function index(): JsonResponse
    {
        $hasil = $this->daftarHasil();
        if ($hasil->isEmpty()) {
            return $this->api(404, 'Hasil perhitungan belum ada. Silakan picu perhitungan terlebih dahulu.');
        }

        return $this->api(200, 'OK', ['data' => $hasil->map(fn (array $baris) => $baris)->values()]);
    }

    public function hitung(): JsonResponse
    {
        if (! $this->saw->jalankan(JalurPerhitungan::Manual)) {
            return $this->api(404, 'Tidak ada data penilaian untuk dihitung');
        }

        return $this->api(200, 'Perhitungan SAW berhasil dan hasil telah disimpan.');
    }

    public function kirimPeringatan(string $npm): JsonResponse
    {
        $mahasiswa = Mahasiswa::where('npm', $npm)->first();
        if (! $mahasiswa) {
            return $this->api(404, "Mahasiswa dengan NPM {$npm} tidak ditemukan.");
        }

        [$kode, $pesan] = $this->saw->kirimPeringatanTunggal($mahasiswa);

        return $this->api($kode, $pesan);
    }

    public function ekspor(): StreamedResponse|JsonResponse
    {
        $hasil = $this->daftarHasil();
        if ($hasil->isEmpty()) {
            return $this->api(404, 'Tidak ada data hasil perhitungan untuk diekspor.');
        }

        $kolom = array_keys($hasil->first());
        $lembar = new Spreadsheet;
        $sheet = $lembar->getActiveSheet()->setTitle('Hasil');
        $jumlahKolom = count($kolom);
        $hurufTerakhir = Coordinate::stringFromColumnIndex($jumlahKolom);

        $sheet->mergeCells("A1:{$hurufTerakhir}1");
        $sheet->setCellValue('A1', 'HASIL AKHIR PENILIAN KINERJA MAHASISWA DENGAN METODE SAW');
        $sheet->getStyle('A1')->getFont()->setName('Times New Roman')->setSize(12)->setBold(true);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        foreach ($kolom as $i => $nama) {
            $sheet->setCellValue([$i + 1, 2], ucwords(str_replace('_', ' ', $nama)));
        }
        $sheet->getStyle("A2:{$hurufTerakhir}2")->getFont()->setName('Times New Roman')->setSize(12)->setBold(true);
        $sheet->getStyle("A2:{$hurufTerakhir}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $baris = 3;
        foreach ($hasil as $item) {
            foreach (array_values($item) as $i => $nilai) {
                $sheet->setCellValue([$i + 1, $baris], $nilai);
            }
            $baris++;
        }

        $sheet->getStyle("A2:{$hurufTerakhir}".($baris - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A3:{$hurufTerakhir}".($baris - 1))->getFont()->setName('Times New Roman')->setSize(12);

        foreach ($kolom as $i => $nama) {
            $panjang = strlen($nama);
            foreach ($hasil as $item) {
                $panjang = max($panjang, strlen((string) array_values($item)[$i]));
            }
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth($panjang + 2);
        }
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(35);

        return response()->streamDownload(
            fn () => (new Xlsx($lembar))->save('php://output'),
            'Hasil Penilaian SAW.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function daftarHasil(): Collection
    {
        return HasilPenilaian::with('mahasiswa')->orderBy('id')->get()->map(function (HasilPenilaian $h) {
            $baris = ['npm' => $h->mahasiswa->npm, 'nama' => $h->mahasiswa->nama];
            foreach (['c1', 'c2', 'c3'] as $kunci) {
                if ($h->{"{$kunci}_normalized"} !== null) {
                    $baris["{$kunci}_normalized"] = $h->{"{$kunci}_normalized"};
                }
            }

            return $baris + [
                'skor_akhir_saw' => $h->skor_akhir_saw,
                'skor_akhir_standar' => $h->skor_akhir_standar,
                'status' => $h->status,
                'ranking_saw' => $h->ranking_saw,
                'ranking_standar' => $h->ranking_standar,
            ];
        });
    }
}
