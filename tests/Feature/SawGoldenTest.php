<?php

namespace Tests\Feature;

use App\Mail\HasilApresiasiMail;
use App\Mail\HasilPeringatanMail;
use App\Mail\NotifikasiAdminMail;
use App\Models\HasilPenilaian;
use App\Models\Jadwal;
use App\Models\Kelompok;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use App\Saw\JalurPerhitungan;
use App\Saw\SawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SawGoldenTest extends TestCase
{
    use RefreshDatabase;

    private array $golden;

    protected function setUp(): void
    {
        parent::setUp();

        $this->golden = json_decode(file_get_contents(base_path('tests/Fixtures/saw_golden.json')), true);
        Mail::fake();
        User::factory()->create(['username' => 'admin', 'email' => 'admin@example.test']);
        $this->muatData();
    }

    private function muatData(): void
    {
        $kelompok = Kelompok::create(['nama' => 'KIP-K']);
        $email = collect($this->golden['input']['mahasiswa'])->pluck('email', 'npm');

        foreach ($this->golden['input']['penilaian'] as $p) {
            $mahasiswa = Mahasiswa::create([
                'kelompok_id' => $kelompok->id,
                'npm' => $p['npm'],
                'nama' => $p['nama'],
                'email' => $email[$p['npm']] ?? null,
                'semester' => $p['semester'],
            ]);
            Penilaian::create([
                'mahasiswa_id' => $mahasiswa->id,
                'jabatan_struktur' => $p['jabatan_struktur'],
                'keterlibatan_program_kerja' => $p['keterlibatan_program_kerja'],
                'penilaian_kinerja' => $p['penilaian_kinerja'],
                'keikutsertaan_lomba' => $p['keikutsertaan_lomba'],
                'keaktifan_organisasi' => $p['keaktifan_organisasi'],
                'ipk' => $p['ipk'],
                'persentase_kehadiran' => $p['persentase_kehadiran'],
            ]);
        }
    }

    private function jalankan(string $jalur): void
    {
        $service = app(SawService::class);

        if ($jalur === 'manual') {
            $this->assertTrue($service->jalankan(JalurPerhitungan::Manual));

            return;
        }

        $service->jalankanJadwal(Jadwal::create([
            'nama_periode' => 'Semester Genap 2025',
            'jalankan_pada' => now(),
        ]));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function hasilTersimpan(): array
    {
        return HasilPenilaian::with('mahasiswa')->orderBy('id')->get()
            ->mapWithKeys(fn (HasilPenilaian $h) => [$h->mahasiswa->npm => $h])
            ->all();
    }

    /**
     * @dataProvider jalurProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('jalurProvider')]
    public function test_hasil_sama_dengan_sistem_lama(string $jalur): void
    {
        $this->jalankan($jalur);

        $harapan = $this->golden['expected'][$jalur]['hasil'];
        $tersimpan = $this->hasilTersimpan();

        $this->assertCount(count($harapan), $tersimpan);
        $this->assertSame(array_column($harapan, 'npm'), array_keys($tersimpan), 'urutan penyimpanan = urutan ranking SAW');

        foreach ($harapan as $baris) {
            $hasil = $tersimpan[$baris['npm']];
            $this->assertEqualsWithDelta($baris['skor_akhir_saw'], $hasil->skor_akhir_saw, 1e-9, "skor SAW {$baris['npm']}");
            $this->assertEqualsWithDelta($baris['skor_akhir_standar'], $hasil->skor_akhir_standar, 1e-9, "skor standar {$baris['npm']}");
            $this->assertSame($baris['status'], $hasil->status, "status {$baris['npm']}");
            $this->assertSame($baris['ranking_saw'], $hasil->ranking_saw, "ranking SAW {$baris['npm']}");
            $this->assertSame($baris['ranking_standar'], $hasil->ranking_standar, "ranking standar {$baris['npm']}");

            foreach (['c1', 'c2', 'c3'] as $kunci) {
                $kolom = "{$kunci}_normalized";
                if (array_key_exists($kolom, $baris)) {
                    $this->assertEqualsWithDelta($baris[$kolom], $hasil->{$kolom}, 1e-9, "{$kolom} {$baris['npm']}");
                } else {
                    $this->assertNull($hasil->{$kolom});
                }
            }
        }
    }

    /**
     * @dataProvider jalurProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('jalurProvider')]
    public function test_email_sama_dengan_sistem_lama(string $jalur): void
    {
        $this->jalankan($jalur);

        $emailLama = collect($this->golden['expected'][$jalur]['emails']);

        $peringatan = Mail::queued(HasilPeringatanMail::class)->map(fn ($m) => [
            'to' => $m->to[0]['address'], 'nama' => $m->nama, 'kriteria_lemah' => $m->kriteriaLemah, 'periode' => $m->periode,
        ])->values()->all();
        $apresiasi = Mail::queued(HasilApresiasiMail::class)->map(fn ($m) => [
            'to' => $m->to[0]['address'], 'nama' => $m->nama, 'periode' => $m->periode,
        ])->values()->all();

        $this->assertSame(
            $emailLama->where('type', 'peringatan')->map(fn ($e) => collect($e)->except('type')->all())->values()->all(),
            $peringatan
        );
        $this->assertSame(
            $emailLama->where('type', 'apresiasi')->map(fn ($e) => collect($e)->except('type')->all())->values()->all(),
            $apresiasi
        );

        $admin = Mail::queued(NotifikasiAdminMail::class)->map(fn ($m) => [
            'to' => $m->to[0]['address'], 'periode' => $m->periode,
        ])->values()->all();
        $this->assertSame($this->golden['expected'][$jalur]['admin_notified'], $admin);
    }

    public static function jalurProvider(): array
    {
        return ['jalur manual' => ['manual'], 'jalur terjadwal' => ['terjadwal']];
    }

    public function test_perhitungan_ulang_menimpa_hasil_lama(): void
    {
        $this->jalankan('manual');
        $this->jalankan('terjadwal');

        $this->assertSame(count($this->golden['input']['penilaian']), HasilPenilaian::count());
    }

    public function test_tanpa_data_penilaian_manual_gagal_dan_terjadwal_tidak_memberi_tahu_admin(): void
    {
        Penilaian::query()->delete();

        $this->assertFalse(app(SawService::class)->jalankan(JalurPerhitungan::Manual));

        app(SawService::class)->jalankanJadwal(Jadwal::create(['nama_periode' => 'Kosong', 'jalankan_pada' => now()]));
        Mail::assertNothingQueued();
        $this->assertSame(0, HasilPenilaian::count());
    }
}
