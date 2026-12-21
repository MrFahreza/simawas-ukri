@extends('layouts.guest')

@section('title', 'Login')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
@endpush

@section('content')
    <div class="login-wrapper">
        <div class="login-container">
            <h1>LOGIN</h1>
            <form id="login-form">
                <div class="input-group">
                    <input type="text" id="username" name="username" placeholder="Username" required>
                </div>
                <div class="input-group">
                    <input type="password" id="password" name="password" placeholder="Password" required>
                    <i class="fa-solid fa-eye" id="togglePassword"></i>
                </div>
                <button type="submit" class="login-button">LOGIN</button>
                <div class="reset-link-container">
                    <a href="{{ url('/reset-password') }}" class="reset-link">Lupa Password?</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/login.js') }}"></script>
@endpush
