@extends('layouts.guest')

@section('title', 'Reset Password')

@section('footer_class', 'main-footer')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/reset-password.css') }}">
@endpush

@section('content')
    <main class="content-wrapper">
        <div class="reset-container">
            <h1>Reset Password</h1>
            <p>Masukkan username Anda. Password baru akan dikirim ke email yang terdaftar.</p>

            <form id="reset-form">
                <div class="input-group">
                    <input type="text" id="username" name="username" placeholder="Username" required>
                </div>
                <button type="submit" class="reset-button">KIRIM</button>
            </form>

            <div class="back-to-login">
                <a href="{{ url('/login') }}">Kembali ke Login</a>
            </div>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reset-password.js') }}"></script>
@endpush
