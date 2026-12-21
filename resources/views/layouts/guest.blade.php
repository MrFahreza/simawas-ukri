<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ config('app.name') }}</title>
    @stack('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
    @yield('content')

    <footer @hasSection('footer_class') class="@yield('footer_class')" @endif>
        @include('partials.footer')
    </footer>

    <script src="{{ asset('assets/js/api.js') }}"></script>
    @stack('scripts')
</body>

</html>
