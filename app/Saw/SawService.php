<?php

namespace App\Saw;

use App\Mail\HasilApresiasiMail;
use App\Mail\HasilPeringatanMail;
use App\Mail\NotifikasiAdminMail;
use App\Models\HasilPenilaian;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SawService
{
    public const STATUS_TERPENUHI = 'Standar Terpenuhi';

    public const STATUS_PERINGATAN = 'Perlu Peringatan';

    public function __construct(private readonly SawCalculator $kalkulator) {}

    public function jalankan(JalurPerhitungan $jalur, string $periode = 'Manual'): bool
    {
        $daftarPenilaian = Penilaian::with('mahasiswa')->orderBy('id')->get();

        if ($daftarPenilaian->isEmpty()) {
            return false;
        }

        $hasil = $this->kalkulator->hitung(
            $daftarPenilaian->map(fn (Penilaian $p) => [
                'id' => $p->id,
                'nilai' => $this->nilaiKriteria($p),
            ])->all()
        );

        $periodeEmail = $jalur === JalurPerhitungan::Manual ? 'ini' : $periode;
        $ratingLemah = config("saw.rating_lemah_maksimum.{$jalur->value}");
        $ambang = (float) config('saw.ambang_peringatan');

        $baris = [];
        $surat = [];
        foreach ($hasil as $indeks => $item) {
            $penilaian = $daftarPenilaian[$indeks];
            $email = $penilaian->mahasiswa->email;
            $status = self::STATUS_TERPENUHI;

            if ($email) {
                if ($item['skor_standar_mentah'] < $ambang) {
                    $status = self::STATUS_PERINGATAN;
                    $lemah = $this->kalkulator->kriteriaLemah($item['rating'], $ratingLemah);
                    if ($lemah) {
                        $surat[] = [$email, new HasilPeringatanMail(
                            $penilaian->mahasiswa->nama, $lemah, $this->ringkasan($penilaian), $periodeEmail
                        )];
                    }
                } else {
                    $surat[] = [$email, new HasilApresiasiMail(
                        $penilaian->mahasiswa->nama, $this->ringkasan($penilaian), $periodeEmail
                    )];
                }
            }

            $simpanNormalisasi = $jalur->simpanNormalisasi();
            $baris[] = [
                'mahasiswa_id' => $penilaian->mahasiswa_id,
                'c1_normalized' => $simpanNormalisasi ? $item['normalisasi']['c1'] : null,
                'c2_normalized' => $simpanNormalisasi ? $item['normalisasi']['c2'] : null,
                'c3_normalized' => $simpanNormalisasi ? $item['normalisasi']['c3'] : null,
                'skor_akhir_saw' => $item['skor_saw'],
                'skor_akhir_standar' => $item['skor_standar'],
                'status' => $status,
                'ranking_saw' => $item['ranking_saw'],
                'ranking_standar' => $item['ranking_standar'],
            ];
        }

        usort($baris, fn ($a, $b) => $a['ranking_saw'] <=> $b['ranking_saw']);
        $sekarang = now();
        $baris = array_map(fn ($b) => $b + ['created_at' => $sekarang, 'updated_at' => $sekarang], $baris);

        DB::transaction(function () use ($baris) {
            HasilPenilaian::query()->delete();
            HasilPenilaian::insert($baris);
        });

        foreach ($surat as [$tujuan, $mailable]) {
            $this->kirim($tujuan, $mailable);
        }

        return true;
    }

    public function jalankanJadwal(Jadwal $jadwal): void
    {
        $berhasil = $this->jalankan(JalurPerhitungan::Terjadwal, $jadwal->nama_periode);

        if (! $berhasil) {
            return;
        }

        $admin = User::where('username', config('simawas.admin.username'))->first();
        if ($admin?->email) {
            $this->kirim($admin->email, new NotifikasiAdminMail($jadwal->nama_periode));
        }
    }

    /**
     * @return array{0: int, 1: string} kode HTTP dan pesan
     */
    public function kirimPeringatanTunggal(Mahasiswa $mahasiswa): array
    {
        $penilaian = $mahasiswa->penilaian;
        if (! $penilaian) {
            return [404, "Data penilaian untuk NPM {$mahasiswa->npm} tidak ditemukan."];
        }

        $nilai = $this->nilaiKriteria($penilaian);
        $rating = [];
        foreach ($nilai as $kunci => $angka) {
            $rating[$kunci] = $this->kalkulator->rating($kunci, $angka);
        }

        $lemah = $this->kalkulator->kriteriaLemah($rating, config('saw.rating_lemah_maksimum.tunggal'));
        if (! $lemah) {
            return [200, 'Mahasiswa ini tidak memiliki kriteria di bawah standar untuk diperingatkan.'];
        }

        if (! $mahasiswa->email) {
            return [400, 'Mahasiswa ini tidak memiliki alamat email.'];
        }

        try {
            Mail::to($mahasiswa->email)->sendNow(
                new HasilPeringatanMail($mahasiswa->nama, $lemah, $this->ringkasan($penilaian), '')
            );
        } catch (Throwable $e) {
            Log::error("Gagal mengirim email peringatan ke {$mahasiswa->email}: {$e->getMessage()}");

            return [500, 'Gagal mengirim email peringatan.'];
        }

        return [200, "Email peringatan berhasil dikirim ke {$mahasiswa->nama}."];
    }

    private function kirim(string $tujuan, $mailable): void
    {
        try {
            Mail::to($tujuan)->send($mailable);
        } catch (Throwable $e) {
            Log::error("Gagal mengirim email ke {$tujuan}: {$e->getMessage()}");
        }
    }

    /**
     * @return array<string, float>
     */
    private function nilaiKriteria(Penilaian $penilaian): array
    {
        $nilai = [];
        foreach (config('saw.kriteria') as $kunci => $definisi) {
            $nilai[$kunci] = (float) $penilaian->{$definisi['kolom']};
        }

        return $nilai;
    }

    /**
     * @return array{keaktifan_organisasi: float, ipk: float, persentase_kehadiran: float}
     */
    private function ringkasan(Penilaian $penilaian): array
    {
        return [
            'keaktifan_organisasi' => $penilaian->keaktifan_organisasi,
            'ipk' => $penilaian->ipk,
            'persentase_kehadiran' => $penilaian->persentase_kehadiran,
        ];
    }
}
