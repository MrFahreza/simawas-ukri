<?php

namespace Tests\Feature;

use App\Mail\HasilPeringatanMail;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class HasilSawApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->actingAs(User::factory()->create());
    }

    private function buatPenilaian(string $npm, array $nilai, ?string $email = 'm@example.test'): Mahasiswa
    {
        $mahasiswa = Mahasiswa::factory()->create(['npm' => $npm, 'nama' => "Mhs {$npm}", 'email' => $email]);
        Penilaian::factory()->create(['mahasiswa_id' => $mahasiswa->id] + $nilai);

        return $mahasiswa;
    }

    public function test_hasil_kosong_dan_hitung_tanpa_data_mengembalikan_404(): void
    {
        $this->getJson('/hasil-saw')->assertStatus(404)
            ->assertJson(['message' => 'Hasil perhitungan belum ada. Silakan picu perhitungan terlebih dahulu.']);
        $this->postJson('/hasil-saw/calculate')->assertStatus(404)
            ->assertJson(['message' => 'Tidak ada data penilaian untuk dihitung']);
    }

    public function test_hitung_lalu_lihat_hasil_berurut_menurut_ranking(): void
    {
        $this->buatPenilaian('1', ['keaktifan_organisasi' => 1, 'ipk' => 1.5, 'persentase_kehadiran' => 0.5], 'a@example.test');
        $this->buatPenilaian('2', ['keaktifan_organisasi' => 5, 'ipk' => 4, 'persentase_kehadiran' => 1], 'b@example.test');

        $this->postJson('/hasil-saw/calculate')->assertOk()
            ->assertJson(['message' => 'Perhitungan SAW berhasil dan hasil telah disimpan.']);

        $this->getJson('/hasil-saw')->assertOk()
            ->assertJsonPath('data.0.npm', '2')
            ->assertJsonPath('data.0.ranking_saw', 1)
            ->assertJsonPath('data.0.skor_akhir_saw', 1)
            ->assertJsonPath('data.0.status', 'Standar Terpenuhi')
            ->assertJsonPath('data.1.status', 'Perlu Peringatan')
            ->assertJsonPath('data.1.c1_normalized', 0.4);
    }

    public function test_ekspor_menghasilkan_xlsx_dengan_judul_dan_header_seperti_lama(): void
    {
        $this->buatPenilaian('1', ['keaktifan_organisasi' => 5, 'ipk' => 4, 'persentase_kehadiran' => 1]);
        $this->postJson('/hasil-saw/calculate')->assertOk();

        $respons = $this->get('/hasil-saw/export')->assertOk();
        $this->assertStringContainsString('Hasil Penilaian SAW.xlsx', $respons->headers->get('Content-Disposition'));

        $jalur = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        file_put_contents($jalur, $respons->streamedContent());
        $sheet = IOFactory::load($jalur)->getActiveSheet();

        $this->assertSame('Hasil', $sheet->getTitle());
        $this->assertSame('HASIL AKHIR PENILIAN KINERJA MAHASISWA DENGAN METODE SAW', $sheet->getCell('A1')->getValue());
        $this->assertSame('Npm', $sheet->getCell('A2')->getValue());
        $this->assertSame('Skor Akhir Saw', $sheet->getCell('F2')->getValue());
        $this->assertEquals('1', $sheet->getCell('A3')->getValue());
        $this->assertSame('Standar Terpenuhi', $sheet->getCell('H3')->getValue());
    }

    public function test_ekspor_tanpa_hasil_mengembalikan_404(): void
    {
        $this->getJson('/hasil-saw/export')->assertStatus(404)
            ->assertJson(['message' => 'Tidak ada data hasil perhitungan untuk diekspor.']);
    }

    public function test_peringatan_tunggal_memakai_ambang_sendiri_dan_periode_kosong(): void
    {
        $this->buatPenilaian('1', ['keaktifan_organisasi' => 5, 'ipk' => 2.5, 'persentase_kehadiran' => 1], 'lemah@example.test');

        $this->postJson('/hasil-saw/send-warning/1')->assertOk()
            ->assertJson(['message' => 'Email peringatan berhasil dikirim ke Mhs 1.']);

        Mail::assertSent(HasilPeringatanMail::class, fn (HasilPeringatanMail $m) => $m->hasTo('lemah@example.test')
            && $m->kriteriaLemah === ['IPK'] && $m->periode === '');
    }

    public function test_peringatan_tunggal_ipk_rating_empat_tidak_dianggap_lemah(): void
    {
        $this->buatPenilaian('1', ['keaktifan_organisasi' => 5, 'ipk' => 3.0, 'persentase_kehadiran' => 1]);

        $this->postJson('/hasil-saw/send-warning/1')->assertOk()
            ->assertJson(['message' => 'Mahasiswa ini tidak memiliki kriteria di bawah standar untuk diperingatkan.']);
        Mail::assertNothingSent();
    }

    public function test_peringatan_tunggal_galat(): void
    {
        $this->postJson('/hasil-saw/send-warning/404')->assertStatus(404)
            ->assertJson(['message' => 'Mahasiswa dengan NPM 404 tidak ditemukan.']);

        Mahasiswa::factory()->create(['npm' => '5']);
        $this->postJson('/hasil-saw/send-warning/5')->assertStatus(404)
            ->assertJson(['message' => 'Data penilaian untuk NPM 5 tidak ditemukan.']);
    }
}
