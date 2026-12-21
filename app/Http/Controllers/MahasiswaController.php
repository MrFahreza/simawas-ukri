<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use App\Models\Mahasiswa;
use App\Support\TabelUnggahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class MahasiswaController extends Controller
{
    private const POLA_EMAIL = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';

    public function index(): JsonResponse
    {
        $data = Mahasiswa::orderBy('id')->get()->map(fn (Mahasiswa $m) => [
            'npm' => $m->npm,
            'nama' => $m->nama,
            'email' => $m->email,
            'semester' => $m->semester,
            'created_at' => $m->created_at?->toIso8601String(),
            'updated_at' => $m->updated_at?->toIso8601String(),
        ]);

        return $this->api(200, 'OK', ['data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $npm = $request->input('npm');
        $nama = $request->input('nama');
        $email = $request->input('email');
        $semester = $request->input('semester');

        if (! $npm || ! $nama || ! $email || ! is_numeric($semester)) {
            return $this->api(400, 'NPM, nama, email, dan semester wajib diisi');
        }
        if (! ctype_digit((string) $npm)) {
            return $this->api(400, 'NPM harus berupa angka');
        }
        if (Mahasiswa::where('npm', $npm)->exists()) {
            return $this->api(409, 'NPM sudah digunakan');
        }
        if (Mahasiswa::where('email', $email)->exists()) {
            return $this->api(409, 'Email sudah digunakan');
        }

        Mahasiswa::create([
            'kelompok_id' => $this->kelompokDefault(),
            'npm' => (string) $npm,
            'nama' => $nama,
            'email' => $email,
            'semester' => (int) $semester,
        ]);

        return $this->api(201, 'Data mahasiswa berhasil ditambahkan');
    }

    public function update(Request $request, string $npm): JsonResponse
    {
        $mahasiswa = Mahasiswa::where('npm', $npm)->first();
        if (! $mahasiswa) {
            return $this->api(404, 'Data mahasiswa tidak ditemukan');
        }

        $data = $request->only(['nama', 'email', 'semester']);
        if (isset($data['email']) && Mahasiswa::where('email', $data['email'])->where('id', '!=', $mahasiswa->id)->exists()) {
            return $this->api(409, 'Email sudah digunakan oleh mahasiswa lain');
        }
        if (isset($data['semester'])) {
            $data['semester'] = (int) $data['semester'];
        }

        $mahasiswa->update($data);

        return $this->api(200, 'Data mahasiswa berhasil diperbarui');
    }

    public function destroy(string $npm): JsonResponse
    {
        $mahasiswa = Mahasiswa::where('npm', $npm)->first();
        if (! $mahasiswa) {
            return $this->api(404, 'Data mahasiswa tidak ditemukan');
        }

        $mahasiswa->delete();

        return $this->api(200, 'Data mahasiswa dan data penilaian terkait berhasil dihapus');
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

        $diharapkan = ['npm', 'nama', 'email', 'semester'];
        if ($tabel['kolom'] !== $diharapkan) {
            return $this->api(400, 'Format kolom tidak sesuai. Harap gunakan urutan: '.implode(', ', $diharapkan));
        }

        $npmAda = Mahasiswa::pluck('npm')->flip()->all();
        $emailAda = Mahasiswa::whereNotNull('email')->pluck('email')->flip()->all();
        $kelompokId = $this->kelompokDefault();
        $galat = [];
        $dilihat = ['npm' => [], 'email' => []];
        $siapSimpan = [];

        foreach ($tabel['baris'] as $indeks => $baris) {
            if ($baris === null) {
                continue;
            }
            $nomor = $indeks + 2;
            $valid = true;
            ['npm' => $npm, 'nama' => $nama, 'email' => $email, 'semester' => $semester] = $baris;

            if (! ($npm && ctype_digit($npm))) {
                $galat[] = "Baris {$nomor}: Kolom 'npm' harus berupa angka.";
                $valid = false;
            }
            if (! ($email && preg_match(self::POLA_EMAIL, $email))) {
                $galat[] = "Baris {$nomor}: Kolom 'email' tidak memiliki format yang valid.";
                $valid = false;
            }
            if (! is_numeric($semester) || (string) (int) $semester !== (string) $semester) {
                $galat[] = "Baris {$nomor}: Kolom 'semester' harus berupa angka.";
                $valid = false;
            } elseif ((int) $semester < 1 || (int) $semester > 14) {
                $galat[] = "Baris {$nomor}: Kolom 'semester' harus bernilai antara 1 dan 14.";
                $valid = false;
            }

            if ($valid) {
                if (isset($npmAda[$npm])) {
                    $galat[] = "Baris {$nomor}: NPM {$npm} sudah ada di database.";
                    $valid = false;
                }
                if (isset($emailAda[$email])) {
                    $galat[] = "Baris {$nomor}: Email {$email} sudah ada di database.";
                    $valid = false;
                }
                if (isset($dilihat['npm'][$npm])) {
                    $galat[] = "Baris {$nomor}: NPM {$npm} duplikat di dalam file.";
                    $valid = false;
                }
                if (isset($dilihat['email'][$email])) {
                    $galat[] = "Baris {$nomor}: Email {$email} duplikat di dalam file.";
                    $valid = false;
                }
            }

            if (! $valid) {
                continue;
            }

            $dilihat['npm'][$npm] = true;
            $dilihat['email'][$email] = true;
            $siapSimpan[] = [
                'kelompok_id' => $kelompokId,
                'npm' => $npm,
                'nama' => $nama ?? '',
                'email' => $email,
                'semester' => (int) $semester,
            ];
        }

        foreach ($siapSimpan as $data) {
            Mahasiswa::create($data);
        }
        $jumlah = count($siapSimpan);

        return $this->api(200, "Proses impor selesai. Berhasil menambahkan {$jumlah} data.", [
            'data_berhasil_ditambahkan' => $jumlah,
            'catatan_error_data_dilewati' => $galat,
        ]);
    }

    private function kelompokDefault(): int
    {
        return Kelompok::firstOrCreate(['nama' => 'KIP-K'])->id;
    }
}
