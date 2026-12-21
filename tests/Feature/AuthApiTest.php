<?php

namespace Tests\Feature;

use App\Mail\PasswordBaruMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['username' => 'admin', 'email' => 'admin@example.test', 'password' => 'rahasia-lama']);
    }

    public function test_halaman_login_tampil_untuk_tamu_dan_dashboard_mengarahkan_ke_login(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_berhasil_lalu_dashboard_dan_halaman_lain_dapat_dibuka(): void
    {
        $this->postJson('/login', ['username' => 'admin', 'password' => 'rahasia-lama'])
            ->assertOk()->assertJson(['code' => 200, 'message' => 'Login berhasil!']);

        foreach (['/dashboard', '/dashboard/data-mahasiswa', '/dashboard/penilaian-mahasiswa', '/dashboard/tambah-jadwal', '/dashboard/ubah-email', '/ubah-password'] as $halaman) {
            $this->get($halaman)->assertOk();
        }
        $this->get('/login')->assertRedirect('/dashboard');
    }

    public function test_login_gagal_mengikuti_kode_sistem_lama(): void
    {
        $this->postJson('/login', ['username' => 'admin'])->assertStatus(400)->assertJson(['message' => 'Username dan password dibutuhkan']);
        $this->postJson('/login', ['username' => 'tidak-ada', 'password' => 'x'])->assertStatus(404)->assertJson(['message' => 'Username tidak ditemukan']);
        $this->postJson('/login', ['username' => 'admin', 'password' => 'salah'])->assertStatus(401)->assertJson(['message' => 'Password salah']);
    }

    public function test_api_tanpa_sesi_dijawab_405_agar_js_mengarahkan_ke_login(): void
    {
        $this->getJson('/mahasiswa')->assertStatus(405)->assertJson(['code' => 405]);
        $this->postJson('/hasil-saw/calculate')->assertStatus(405);
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->admin)->postJson('/logout')->assertOk();
        $this->assertGuest();
    }

    public function test_ubah_password(): void
    {
        $this->actingAs($this->admin);

        $this->postJson('/change-password', ['old_password' => 'x'])->assertStatus(400);
        $this->postJson('/change-password', ['old_password' => 'salah', 'new_password' => 'baru-123'])
            ->assertStatus(401)->assertJson(['message' => 'Password lama salah']);
        $this->postJson('/change-password', ['old_password' => 'rahasia-lama', 'new_password' => 'baru-123'])
            ->assertOk()->assertJson(['message' => 'Password berhasil diubah']);

        $this->assertTrue(password_verify('baru-123', $this->admin->fresh()->password));
    }

    public function test_ubah_email_memerlukan_password(): void
    {
        $this->actingAs($this->admin);

        $this->postJson('/change-email', ['new_email' => 'baru@example.test', 'password' => 'salah'])
            ->assertStatus(401)->assertJson(['message' => 'Password salah, perubahan email dibatalkan']);
        $this->postJson('/change-email', ['new_email' => 'bukan-email', 'password' => 'rahasia-lama'])->assertStatus(400);
        $this->postJson('/change-email', ['new_email' => 'baru@example.test', 'password' => 'rahasia-lama'])
            ->assertOk()->assertJson(['message' => 'Email berhasil diubah menjadi baru@example.test']);

        $this->assertSame('baru@example.test', $this->admin->fresh()->email);
    }

    public function test_lupa_password_membuat_password_acak_baru_dan_mengirimkannya_lewat_email(): void
    {
        Mail::fake();

        $this->postJson('/forgot-password', [])->assertStatus(400);
        $this->postJson('/forgot-password', ['username' => 'tidak-ada'])->assertStatus(404);
        $this->postJson('/forgot-password', ['username' => 'admin'])
            ->assertOk()->assertJson(['message' => 'Password baru telah dikirim ke email Anda.']);

        Mail::assertSent(PasswordBaruMail::class, function (PasswordBaruMail $mail) {
            $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $mail->passwordBaru);
            $this->assertTrue(password_verify($mail->passwordBaru, $this->admin->fresh()->password));

            return $mail->hasTo('admin@example.test');
        });
    }
}
