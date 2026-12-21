<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Saw\KeaktifanOrganisasi;
use App\Support\PyRound;
use App\Support\TabelUnggahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class PenilaianController extends Controller
{
    private const INDIKATOR = ['jabatan_struktur', 'keterlibatan_program_kerja', 'penilaian_kinerja', 'keikutsertaan_lomba'];

    public function index(): JsonResponse
    {
        $data = Penilaian::with('mahasiswa')->orderBy('id')->get()->map(fn (Penilaian $p) => [
            '_id' => (string) $p->id,
            'npm' => $p->mahasiswa->npm,
            'nama' => $p->mahasiswa->nama,
            'semester' => $p->mahasiswa->semester,
            'jabatan_struktur' => $p->jabatan_struktur,
            'keterlibatan_program_kerja' => $p->keterlibatan_program_kerja,
            'penilaian_kinerja' => $p->penilaian_kinerja,
            'keikutsertaan_lomba' => $p->keikutsertaan_lomba,
            'keaktifan_organisasi' => $p->keaktifan_organisasi,
            'ipk' => $p->ipk,
            'persentase_kehadiran' => $p->persentase_kehadiran,
            'created_at' => $p->created_at?->toIso8601String(),
            'updated_at' => $p->updated_at?->toIso8601String(),
        ]);

        return $this->api(200, 'OK', ['data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $npm = $request->input('npm');
        if (! $npm) {
            return $this->api(400, 'NPM mahasiswa dibutuhkan');
        }

        $mahasiswa = Mahasiswa::where('npm', $npm)->first();
        if (! $mahasiswa) {
            return $this->api(404, "Mahasiswa dengan NPM {$npm} tidak ditemukan");
        }
        if (Penilaian::where('mahasiswa_id', $mahasiswa->id)->exists()) {
            return $this->api(409, "Mahasiswa dengan NPM {$npm} sudah memiliki data penilaian");
        }

        [$nilai, $galat] = $this->validasi($request->all());
        if ($galat) {
            return $this->api(400, $galat);
        }

        $nilai['keaktifan_organisasi'] = KeaktifanOrganisasi::hitung($nilai + array_fill_keys(self::INDIKATOR, 0));
        Penilaian::create(['mahasiswa_id' => $mahasiswa->id] + $nilai);

        return $this->api(201, 'Data penilaian berhasil ditambahkan');
    }

    public function update(Request $request, string $npm): JsonResponse
    {
        [$nilai, $galat] = $this->validasi($request->all());
        if ($galat) {
            return $this->api(400, $galat);
        }

        $penilaian = Penilaian::whereHas('mahasiswa', fn ($q) => $q->where('npm', $npm))->first();
        if (! $penilaian) {
            return $this->api(404, 'Data penilaian tidak ditemukan');
        }

        $penilaian->fill($nilai);
        $penilaian->keaktifan_organisasi = KeaktifanOrganisasi::hitung($penilaian->only(self::INDIKATOR));
        $penilaian->save();

        return $this->api(200, 'Data penilaian berhasil diperbarui');
    }

    public function destroy(string $npm): JsonResponse
    {
        $penilaian = Penilaian::whereHas('mahasiswa', fn ($q) => $q->where('npm', $npm))->first();
        if (! $penilaian) {
            return $this->api(404, 'Data penilaian tidak ditemukan');
        }

        $penilaian->delete();

        return $this->api(200, 'Data penilaian berhasil dihapus');
    }

    public function import(Request $request): JsonResponse
    {
        $berkas = $request->file('file');
        if (! $berkas) {
            return $this->api(400, 'Tidak ada file yang diunggah');
        }

        try {
            $tabel = TabelUnggahan::baca($berkas);
        } catch (InvalidArgumentException $e) {
            return $this->api(400, $e->getMessage());
        } catch (Throwable $e) {
            return $this->api(500, "Gagal memproses file: {$e->getMessage()}");
        }

        $kolomDikenal = ['npm', ...self::INDIKATOR, 'ipk', 'persentase_kehadiran'];
        if (! in_array('npm', $tabel['kolom'], true)) {
            return $this->api(400, "File yang diunggah harus memiliki kolom 'npm'.");
        }
        $tidakDikenal = array_diff($tabel['kolom'], $kolomDikenal);
        if ($tidakDikenal) {
            return $this->api(400, 'Ditemukan nama kolom yang tidak dikenal: '.implode(', ', $tidakDikenal));
        }

        $mahasiswa = Mahasiswa::all()->keyBy('npm');
        $galat = [];
        $ditambahkan = 0;
        $diperbarui = 0;

        foreach ($tabel['baris'] as $indeks => $baris) {
            if ($baris === null) {
                continue;
            }
            $nomor = $indeks + 2;
            $npm = $baris['npm'];

            if (! $npm || ! ctype_digit($npm) || ! $mahasiswa->has($npm)) {
                $galat[] = "Baris {$nomor}: NPM '{$npm}' tidak valid atau tidak ditemukan (dilewati).";

                continue;
            }

            $muatan = [];
            $galatBaris = [];
            foreach ($tabel['kolom'] as $kolom) {
                $teks = $baris[$kolom] ?? null;
                if ($kolom === 'npm' || $teks === null) {
                    continue;
                }
                if (! is_numeric($teks)) {
                    $galatBaris[] = "Kolom '{$kolom}' ({$teks}) harus berupa angka.";

                    continue;
                }
                $angka = (float) $teks;

                if (in_array($kolom, self::INDIKATOR, true) && ! ($angka >= 0 && $angka <= 5)) {
                    $galatBaris[] = "Kolom '{$kolom}' ({$teks}) harus antara 0 dan 5.";
                } elseif ($kolom === 'ipk' && ! ($angka >= 0 && $angka <= 4)) {
                    $galatBaris[] = "Kolom 'ipk' ({$teks}) harus antara 0 dan 4.";
                } elseif ($kolom === 'persentase_kehadiran') {
                    if (! ($angka >= 0 && $angka <= 100)) {
                        $galatBaris[] = "Kolom 'persentase_kehadiran' ({$teks}) harus antara 0 dan 100.";
                    } else {
                        $muatan[$kolom] = PyRound::round($angka / 100.0, 3);
                    }
                } else {
                    $muatan[$kolom] = $angka;
                }
            }

            if ($galatBaris) {
                $galat[] = "Baris {$nomor} (NPM: {$npm}): ".implode(' | ', $galatBaris).' (dilewati).';

                continue;
            }
            if (! $muatan) {
                continue;
            }

            $penilaian = Penilaian::firstOrNew(['mahasiswa_id' => $mahasiswa[$npm]->id]);
            $baru = ! $penilaian->exists;
            $penilaian->fill($muatan);
            $penilaian->keaktifan_organisasi = KeaktifanOrganisasi::hitung($penilaian->only(self::INDIKATOR));

            if ($baru) {
                $penilaian->save();
                $ditambahkan++;
            } elseif ($penilaian->isDirty()) {
                $penilaian->save();
                $diperbarui++;
            }
        }

        return $this->api(200, "Proses impor selesai. Berhasil menambahkan {$ditambahkan} data baru dan memperbarui {$diperbarui} data.", [
            'details' => [
                'data_ditambahkan' => $ditambahkan,
                'data_diperbarui' => $diperbarui,
                'data_dilewati_errors' => $galat,
            ],
        ]);
    }

    /**
     * @return array{0: array<string, float>, 1: ?string} nilai tervalidasi dan pesan galat
     */
    private function validasi(array $masukan): array
    {
        $nilai = [];

        foreach (self::INDIKATOR as $kolom) {
            if (! array_key_exists($kolom, $masukan) || $masukan[$kolom] === null || $masukan[$kolom] === '') {
                continue;
            }
            if (! is_numeric($masukan[$kolom]) || $masukan[$kolom] < 0 || $masukan[$kolom] > 5) {
                return [[], "Kolom '{$kolom}' harus berupa angka antara 0 dan 5."];
            }
            $nilai[$kolom] = (float) $masukan[$kolom];
        }

        if (array_key_exists('ipk', $masukan) && $masukan['ipk'] !== null && $masukan['ipk'] !== '') {
            if (! is_numeric($masukan['ipk']) || $masukan['ipk'] < 0 || $masukan['ipk'] > 4) {
                return [[], "Kolom 'ipk' harus berupa angka antara 0 dan 4."];
            }
            $nilai['ipk'] = (float) $masukan['ipk'];
        }

        if (array_key_exists('persentase_kehadiran', $masukan) && $masukan['persentase_kehadiran'] !== null) {
            if (! is_numeric($masukan['persentase_kehadiran'])) {
                return [[], 'Persentase kehadiran harus berupa angka.'];
            }
            $persen = (float) $masukan['persentase_kehadiran'];
            if (! ($persen >= 0 && $persen <= 100)) {
                return [[], 'Persentase kehadiran harus bernilai antara 0 dan 100.'];
            }
            $nilai['persentase_kehadiran'] = $persen / 100.0;
        }

        return [$nilai, null];
    }
}
