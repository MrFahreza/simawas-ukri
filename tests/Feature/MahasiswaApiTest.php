<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MahasiswaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_tambah_ubah_hapus_dan_daftar_mahasiswa(): void
    {
        $this->postJson('/mahasiswa', ['npm' => '2021001', 'nama' => 'Budi', 'email' => 'budi@example.test', 'semester' => 3])
            ->assertStatus(201)->assertJson(['message' => 'Data mahasiswa berhasil ditambahkan']);
        $this->assertSame('KIP-K', Mahasiswa::first()->kelompok->nama);

        $this->postJson('/mahasiswa', ['npm' => '2021001', 'nama' => 'X', 'email' => 'x@example.test', 'semester' => 1])
            ->assertStatus(409)->assertJson(['message' => 'NPM sudah digunakan']);
        $this->postJson('/mahasiswa', ['npm' => '2021002', 'nama' => 'X', 'email' => 'budi@example.test', 'semester' => 1])
            ->assertStatus(409)->assertJson(['message' => 'Email sudah digunakan']);

        $this->putJson('/mahasiswa/2021001', ['nama' => 'Budi S', 'semester' => 4])->assertOk();
        $this->assertSame('Budi S', Mahasiswa::first()->nama);
        $this->putJson('/mahasiswa/9999', ['nama' => 'X'])->assertStatus(404);

        $this->getJson('/mahasiswa')->assertOk()->assertJsonPath('data.0.npm', '2021001')->assertJsonPath('data.0.semester', 4);

        Penilaian::factory()->create(['mahasiswa_id' => Mahasiswa::first()->id]);
        $this->deleteJson('/mahasiswa/2021001')->assertOk();
        $this->assertSame(0, Penilaian::count());
        $this->deleteJson('/mahasiswa/2021001')->assertStatus(404);
    }

    public function test_npm_non_angka_ditolak(): void
    {
        $this->postJson('/mahasiswa', ['npm' => '<img src=x>', 'nama' => 'X', 'email' => 'x@example.test', 'semester' => 1])
            ->assertStatus(400)->assertJson(['message' => 'NPM harus berupa angka']);
        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_ubah_email_ke_email_mahasiswa_lain_ditolak(): void
    {
        Mahasiswa::factory()->create(['email' => 'a@example.test']);
        $lain = Mahasiswa::factory()->create();

        $this->putJson("/mahasiswa/{$lain->npm}", ['email' => 'a@example.test'])
            ->assertStatus(409)->assertJson(['message' => 'Email sudah digunakan oleh mahasiswa lain']);
    }

    public function test_impor_csv_melewati_baris_bermasalah_dan_melaporkannya(): void
    {
        Mahasiswa::factory()->create(['npm' => '1111', 'email' => 'ada@example.test']);
        $csv = implode("\n", [
            'NPM, Nama ,Email,Semester',
            '2001,Ani,ani@example.test,2',
            'abc,Bad Npm,bad@example.test,2',
            '2002,Bad Mail,bukan-email,2',
            '2003,Bad Sem,sem@example.test,15',
            '1111,Dup Db,dupdb@example.test,2',
            '2004,Dup Mail,ada@example.test,2',
            '2001,Dup File,dupfile@example.test,2',
            '2005,Ok,ok@example.test,14',
        ]);

        $respons = $this->postJson('/mahasiswa/import', ['file' => UploadedFile::fake()->createWithContent('data.csv', $csv)])->assertOk();

        $respons->assertJsonPath('data_berhasil_ditambahkan', 2);
        $this->assertSame([
            "Baris 3: Kolom 'npm' harus berupa angka.",
            "Baris 4: Kolom 'email' tidak memiliki format yang valid.",
            "Baris 5: Kolom 'semester' harus bernilai antara 1 dan 14.",
            'Baris 6: NPM 1111 sudah ada di database.',
            'Baris 7: Email ada@example.test sudah ada di database.',
            'Baris 8: NPM 2001 duplikat di dalam file.',
        ], $respons->json('catatan_error_data_dilewati'));
        $this->assertSame(3, Mahasiswa::count());
    }

    public function test_impor_xlsx_dengan_npm_numerik(): void
    {
        $lembar = new Spreadsheet;
        $sheet = $lembar->getActiveSheet();
        $sheet->fromArray([['npm', 'nama', 'email', 'semester'], [20210099, 'Cici', 'cici@example.test', 5]]);
        $jalur = tempnam(sys_get_temp_dir(), 'mhs').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        $this->postJson('/mahasiswa/import', ['file' => new UploadedFile($jalur, 'mhs.xlsx', null, null, true)])
            ->assertOk()->assertJsonPath('data_berhasil_ditambahkan', 1);
        $this->assertSame('20210099', Mahasiswa::first()->npm);
    }

    public function test_impor_menolak_kolom_salah_format_salah_dan_tanpa_file(): void
    {
        $this->postJson('/mahasiswa/import')->assertStatus(400)->assertJson(['message' => 'Tidak ada file yang diunggah']);
        $this->postJson('/mahasiswa/import', ['file' => UploadedFile::fake()->createWithContent('a.txt', 'x')])
            ->assertStatus(400)->assertJson(['message' => 'Format file tidak didukung. Harap unggah .xlsx atau .csv']);
        $this->postJson('/mahasiswa/import', ['file' => UploadedFile::fake()->createWithContent('a.csv', "nama,npm,email,semester\nA,1,a@b.co,1")])
            ->assertStatus(400)->assertJson(['message' => 'Format kolom tidak sesuai. Harap gunakan urutan: npm, nama, email, semester']);
    }
}
