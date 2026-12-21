@extends('layouts.app')

@section('title', 'Ubah Password')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/ubah-password.css') }}">
@endpush

@section('content')
    <section class="content-panel">
        <h3>Ubah Password Admin</h3>
        <form id="password-form">
            <div class="form-group">
                <label for="current-password">Password Sebelumnya</label>
                <div class="password-wrapper">
                    <input type="password" id="current-password" name="current-password" required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div>
            </div>
            <div class="form-group">
                <label for="new-password">Password Baru</label>
                <div class="password-wrapper">
                    <input type="password" id="new-password" name="new-password" required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm-password">Konfirmasi Password Baru</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm-password" name="confirm-password" required>
                    <i class="fa-solid fa-eye toggle-password"></i>
                </div>
            </div>
            <button type="submit" class="save-btn">Simpan Password</button>
        </form>
        <div class="forgot-password-link">
            <a href="{{ url('/reset-password') }}">Lupa password sebelumnya?</a>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/ubah-password.js') }}"></script>
@endpush
