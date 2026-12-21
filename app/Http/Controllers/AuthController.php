<?php

namespace App\Http\Controllers;

use App\Mail\PasswordBaruMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $username = $request->input('username');
        $password = $request->input('password');

        if (! $username || ! $password) {
            return $this->api(400, 'Username dan password dibutuhkan');
        }

        $user = User::where('username', $username)->first();
        if (! $user) {
            return $this->api(404, 'Username tidak ditemukan');
        }
        if (! Hash::check($password, $user->password)) {
            return $this->api(401, 'Password salah');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->api(200, 'Login berhasil!');
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->api(200, 'Logout berhasil');
    }

    public function lupaPassword(Request $request): JsonResponse
    {
        $username = $request->input('username');
        if (! $username) {
            return $this->api(400, 'Username dibutuhkan');
        }

        $user = User::where('username', $username)->first();
        if (! $user) {
            return $this->api(404, 'Username tidak ditemukan');
        }

        $passwordBaru = $this->passwordAcak();
        $user->update(['password' => $passwordBaru]);

        try {
            Mail::to($user->email)->sendNow(new PasswordBaruMail($passwordBaru));
        } catch (Throwable $e) {
            Log::error("Gagal mengirim email reset password: {$e->getMessage()}");

            return $this->api(500, 'Gagal mengirim email, silakan coba lagi.');
        }

        return $this->api(200, 'Password baru telah dikirim ke email Anda.');
    }

    public function ubahPassword(Request $request): JsonResponse
    {
        $lama = $request->input('old_password');
        $baru = $request->input('new_password');

        if (! $lama || ! $baru) {
            return $this->api(400, 'Password lama dan baru dibutuhkan');
        }

        $user = $request->user();
        if (! Hash::check($lama, $user->password)) {
            return $this->api(401, 'Password lama salah');
        }

        $user->update(['password' => $baru]);

        return $this->api(200, 'Password berhasil diubah');
    }

    public function ubahEmail(Request $request): JsonResponse
    {
        $emailBaru = $request->input('new_email');
        $password = $request->input('password');

        if (! $emailBaru || ! $password) {
            return $this->api(400, 'Email baru dan password dibutuhkan');
        }
        if (! filter_var($emailBaru, FILTER_VALIDATE_EMAIL)) {
            return $this->api(400, 'Format email tidak valid');
        }

        $user = $request->user();
        if (! Hash::check($password, $user->password)) {
            return $this->api(401, 'Password salah, perubahan email dibatalkan');
        }

        $user->update(['email' => $emailBaru]);

        return $this->api(200, "Email berhasil diubah menjadi {$emailBaru}");
    }

    private function passwordAcak(int $panjang = 12): string
    {
        $karakter = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $hasil = '';
        for ($i = 0; $i < $panjang; $i++) {
            $hasil .= $karakter[random_int(0, strlen($karakter) - 1)];
        }

        return $hasil;
    }
}
