<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PenilaianApiTest extends TestCase
{
    use RefreshDatabase;

    private Mahasiswa $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->mahasiswa = Mahasiswa::factory()->create(['npm' => '2021001']);
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'npm' => '2021001', 'jabatan_struktur' => 4, 'keterlibatan_program_kerja' => 3,
            'penilaian_kinerja' => 5, 'keikutsertaan_lomba' => 2, 'ipk' => 3.4, 'persentase_kehadiran' => 85,
        ];
    }

    public function test_tambah_penilaian_menghitung_keaktifan_dan_mengonversi_kehadiran(): void
    {
        $this->postJson('/penilaian', $this->isian())->assertStatus(201);

        $penilaian = Penilaian::first();
        $this->assertSame(3.3, $penilaian->keaktifan_organisasi);
        $this->assertSame(0.85, $penilaian->persentase_kehadiran);
        $this->assertSame(3.4, $penilaian->ipk);
    }

    public function test_keaktifan_dibulatkan_seperti_python(): void
    {
        $this->postJson('/penilaian', $this->isian([
            'jabatan_struktur' => 0, 'keterlibatan_program_kerja' => 2.5, 'penilaian_kinerja' => 0, 'keikutsertaan_lomba' => 0,
        ]))->assertStatus(201);

        $this->assertSame(1.12, Penilaian::first()->keaktifan_organisasi);
    }

    public function test_validasi_tambah_penilaian(): void
    {
        $this->postJson('/penilaian', [])->assertStatus(400)->assertJson(['message' => 'NPM mahasiswa dibutuhkan']);
        $this->postJson('/penilaian', $this->isian(['npm' => '999']))->assertStatus(404)
            ->assertJson(['message' => 'Mahasiswa dengan NPM 999 tidak ditemukan']);
        $this->postJson('/penilaian', $this->isian(['persentase_kehadiran' => 101]))->assertStatus(400)
            ->assertJson(['message' => 'Persentase kehadiran harus bernilai antara 0 dan 100.']);
        $this->postJson('/penilaian', $this->isian(['persentase_kehadiran' => 'abc']))->assertStatus(400)
            ->assertJson(['message' => 'Persentase kehadiran harus berupa angka.']);

        $this->postJson('/penilaian', $this->isian())->assertStatus(201);
        $this->postJson('/penilaian', $this->isian())->assertStatus(409)
            ->assertJson(['message' => 'Mahasiswa dengan NPM 2021001 sudah memiliki data penilaian']);
    }

    public function test_ubah_sebagian_menghitung_ulang_keaktifan(): void
    {
        $this->postJson('/penilaian', $this->isian())->assertStatus(201);

        $this->putJson('/penilaian/2021001', ['jabatan_struktur' => 5, 'persentase_kehadiran' => 90])->assertOk();

        $penilaian = Penilaian::first();
        $this->assertSame(3.5, $penilaian->keaktifan_organisasi);
        $this->assertSame(0.9, $penilaian->persentase_kehadiran);
        $this->assertSame(3.4, $penilaian->ipk);
        $this->putJson('/penilaian/9999', ['ipk' => 3])->assertStatus(404);
    }

    public function test_daftar_dan_hapus_penilaian(): void
    {
        $this->postJson('/penilaian', $this->isian())->assertStatus(201);

        $this->getJson('/penilaian')->assertOk()
            ->assertJsonPath('data.0.npm', '2021001')
            ->assertJsonPath('data.0.nama', $this->mahasiswa->nama)
            ->assertJsonPath('data.0.persentase_kehadiran', 0.85);

        $this->deleteJson('/penilaian/2021001')->assertOk();
        $this->deleteJson('/penilaian/2021001')->assertStatus(404);
        $this->assertNotNull(Mahasiswa::find($this->mahasiswa->id));
    }

    public function test_impor_menambah_memperbarui_dan_melaporkan_galat(): void
    {
        $lain = Mahasiswa::factory()->create(['npm' => '2021002']);
        $csv = implode("\n", [
            'npm,jabatan_struktur,keterlibatan_program_kerja,penilaian_kinerja,keikutsertaan_lomba,ipk,persentase_kehadiran',
            '2021001,4,3,5,2,3.4,85',
            '2021002,1,1,1,1,2.5,50',
            '9999,1,1,1,1,2.5,50',
            '2021001,6,1,1,1,2.5,50',
        ]);

        $respons = $this->postJson('/penilaian/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', $csv)])->assertOk();

        $respons->assertJsonPath('details.data_ditambahkan', 2)->assertJsonPath('details.data_diperbarui', 0);
        $this->assertSame([
            "Baris 4: NPM '9999' tidak valid atau tidak ditemukan (dilewati).",
            "Baris 5 (NPM: 2021001): Kolom 'jabatan_struktur' (6) harus antara 0 dan 5. (dilewati).",
        ], $respons->json('details.data_dilewati_errors'));
        $this->assertSame(0.85, Penilaian::where('mahasiswa_id', $this->mahasiswa->id)->first()->persentase_kehadiran);
        $this->assertSame(0.5, Penilaian::where('mahasiswa_id', $lain->id)->first()->persentase_kehadiran);
    }

    public function test_impor_sebagian_kolom_menggabungkan_dengan_data_lama(): void
    {
        $this->postJson('/penilaian', $this->isian())->assertStatus(201);

        $respons = $this->postJson('/penilaian/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', "npm,ipk\n2021001,3.9")])->assertOk();

        $respons->assertJsonPath('details.data_ditambahkan', 0)->assertJsonPath('details.data_diperbarui', 1);
        $penilaian = Penilaian::first();
        $this->assertSame(3.9, $penilaian->ipk);
        $this->assertSame(0.85, $penilaian->persentase_kehadiran);
        $this->assertSame(3.3, $penilaian->keaktifan_organisasi);
    }

    public function test_impor_menolak_kolom_tidak_dikenal_dan_tanpa_npm(): void
    {
        $this->postJson('/penilaian/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', "npm,gaji\n1,2")])
            ->assertStatus(400)->assertJson(['message' => 'Ditemukan nama kolom yang tidak dikenal: gaji']);
        $this->postJson('/penilaian/import', ['file' => UploadedFile::fake()->createWithContent('p.csv', "ipk\n3")])
            ->assertStatus(400)->assertJson(['message' => "File yang diunggah harus memiliki kolom 'npm'."]);
    }
}
