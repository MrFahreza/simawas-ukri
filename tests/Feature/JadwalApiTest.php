<?php

namespace Tests\Feature;

use App\Mail\NotifikasiAdminMail;
use App\Models\HasilPenilaian;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JadwalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->actingAs(User::factory()->create(['username' => 'admin', 'email' => 'admin@example.test']));
    }

    public function test_tambah_jadwal_waktu_wib_dan_tampil_di_daftar(): void
    {
        $waktu = now()->addDay()->format('Y-m-d\TH:i');

        $this->postJson('/jadwal', ['run_date' => $waktu, 'period_name' => 'Semester Ganjil 2026'])
            ->assertStatus(201)->assertJson(['message' => "Jadwal untuk 'Semester Ganjil 2026' berhasil dibuat."]);

        $this->getJson('/jadwal')->assertOk()
            ->assertJsonPath('data.0.period_name', 'Semester Ganjil 2026')
            ->assertJsonPath('data.0.status', false)
            ->assertJsonPath('data.0._id', (string) Jadwal::first()->id);
        $this->assertStringEndsWith('+07:00', $this->getJson('/jadwal')->json('data.0.run_date'));
        $this->assertSame($waktu, Jadwal::first()->jalankan_pada->format('Y-m-d\TH:i'));
    }

    public function test_validasi_tambah_jadwal(): void
    {
        $this->postJson('/jadwal', ['period_name' => 'X'])->assertStatus(400)->assertJson(['message' => 'run_date dan period_name dibutuhkan']);
        $this->postJson('/jadwal', ['run_date' => 'bukan tanggal', 'period_name' => 'X'])->assertStatus(400)
            ->assertJson(['message' => 'Format tanggal tidak valid. Gunakan YYYY-MM-DDTHH:MM']);
        $this->postJson('/jadwal', ['run_date' => now()->subHour()->format('Y-m-d\TH:i'), 'period_name' => 'X'])->assertStatus(400)
            ->assertJson(['message' => 'Waktu jadwal tidak boleh di masa lalu.']);
    }

    public function test_hapus_jadwal(): void
    {
        $jadwal = Jadwal::create(['nama_periode' => 'X', 'jalankan_pada' => now()->addDay()]);

        $this->deleteJson("/jadwal/{$jadwal->id}")->assertOk();
        $this->deleteJson("/jadwal/{$jadwal->id}")->assertStatus(404);
        $this->deleteJson('/jadwal/abc')->assertStatus(404);
    }

    public function test_command_menjalankan_jadwal_jatuh_tempo_sekali_saja(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Penilaian::factory()->create(['mahasiswa_id' => $mahasiswa->id, 'keaktifan_organisasi' => 5, 'ipk' => 4, 'persentase_kehadiran' => 1]);
        $jatuhTempo = Jadwal::create(['nama_periode' => 'Genap 2026', 'jalankan_pada' => now()->subMinute()]);
        $belum = Jadwal::create(['nama_periode' => 'Nanti', 'jalankan_pada' => now()->addDay()]);

        $this->artisan('simawas:jalankan-jadwal')->assertSuccessful();
        $this->artisan('simawas:jalankan-jadwal')->assertSuccessful();

        $this->assertTrue($jatuhTempo->fresh()->selesai);
        $this->assertFalse($belum->fresh()->selesai);
        $this->assertSame(1, HasilPenilaian::count());
        Mail::assertQueued(NotifikasiAdminMail::class, 1);
        Mail::assertQueued(NotifikasiAdminMail::class, fn ($m) => $m->hasTo('admin@example.test') && $m->periode === 'Genap 2026');
    }

    public function test_jadwal_tanpa_data_penilaian_tetap_ditandai_selesai_tanpa_email_admin(): void
    {
        $jadwal = Jadwal::create(['nama_periode' => 'Kosong', 'jalankan_pada' => now()->subMinute()]);

        $this->artisan('simawas:jalankan-jadwal')->assertSuccessful();

        $this->assertTrue($jadwal->fresh()->selesai);
        Mail::assertNothingQueued();
    }

    public function test_scheduler_terdaftar_setiap_menit(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('simawas:jalankan-jadwal')->assertSuccessful();
    }
}
