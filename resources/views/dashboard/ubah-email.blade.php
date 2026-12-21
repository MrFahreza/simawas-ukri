@extends('layouts.app')

@section('title', 'Ubah Email Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/ubah-email.css') }}">
@endpush

@section('content')
    <section class="content-panel">
        <h3>Ubah Email Admin</h3>
        <form id="email-form">
            <div class="form-group">
                <label for="admin-email">Email Admin Baru</label>
                <input type="email" id="admin-email" name="admin-email" placeholder="Masukkan email baru..." required>
            </div>

            <div class="form-group">
                <label for="current-password">Password Saat Ini</label>
                <div class="password-wrapper">
                    <input type="password" id="current-password" name="current-password"
                        placeholder="Masukkan password Anda..." required>
                    <i class="fa-solid fa-eye" id="toggle-password"></i>
                </div>
            </div>

            <button type="submit" class="save-btn">Simpan Perubahan</button>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/ubah-email.js') }}"></script>
@endpush
