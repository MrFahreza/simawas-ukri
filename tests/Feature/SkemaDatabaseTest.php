<?php

namespace Tests\Feature;

use App\Models\HasilPenilaian;
use App\Models\Kelompok;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SkemaDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_kelompok_kipk_dan_admin_dari_konfigurasi(): void
    {
        config()->set('simawas.admin', ['username' => 'admin', 'email' => 'admin@simawas.test', 'password' => 'rahasia-123']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Kelompok::where('nama', 'KIP-K')->count());
        $admin = User::where('username', 'admin')->sole();
        $this->assertSame('admin@simawas.test', $admin->email);
        $this->assertTrue(Hash::check('rahasia-123', $admin->password));
    }

    public function test_seeder_admin_menolak_password_kosong(): void
    {
        config()->set('simawas.admin', ['username' => 'admin', 'email' => 'a@b.test', 'password' => null]);

        $this->expectException(RuntimeException::class);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_menghapus_mahasiswa_ikut_menghapus_penilaian_dan_hasil(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Penilaian::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
        HasilPenilaian::create([
            'mahasiswa_id' => $mahasiswa->id,
            'skor_akhir_saw' => 0.9,
            'skor_akhir_standar' => 0.8,
            'status' => 'Standar Terpenuhi',
            'ranking_saw' => 1,
            'ranking_standar' => 1,
        ]);

        $mahasiswa->delete();

        $this->assertSame(0, Penilaian::count());
        $this->assertSame(0, HasilPenilaian::count());
    }

    public function test_npm_dan_email_mahasiswa_harus_unik(): void
    {
        $pertama = Mahasiswa::factory()->create(['email' => 'sama@example.test']);

        $this->expectException(QueryException::class);
        Mahasiswa::factory()->create(['npm' => $pertama->npm]);
    }

    public function test_email_mahasiswa_boleh_kosong_lebih_dari_satu(): void
    {
        Mahasiswa::factory()->count(2)->create(['email' => null]);

        $this->assertSame(2, Mahasiswa::whereNull('email')->count());
    }

    public function test_satu_mahasiswa_hanya_punya_satu_penilaian(): void
    {
        $mahasiswa = Mahasiswa::factory()->create();
        Penilaian::factory()->create(['mahasiswa_id' => $mahasiswa->id]);

        $this->expectException(QueryException::class);
        Penilaian::factory()->create(['mahasiswa_id' => $mahasiswa->id]);
    }

    public function test_persentase_kehadiran_disimpan_dan_dibaca_apa_adanya(): void
    {
        $penilaian = Penilaian::factory()->create(['persentase_kehadiran' => 0.85, 'ipk' => 2.75]);

        $penilaian->refresh();

        $this->assertSame(0.85, $penilaian->persentase_kehadiran);
        $this->assertSame(2.75, $penilaian->ipk);
    }
}
