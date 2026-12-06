<head>
    @php
        $schoolSetting = \App\Models\SchoolSetting::current();
        $favicon = !empty($schoolSetting->favicon)
            ? asset($schoolSetting->favicon)
            : (!empty($schoolSetting->logo) ? asset($schoolSetting->logo) : asset('assets/dist/img/AdminLTELogo.png'));
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $tabTitle = trim($__env->yieldContent('title'))
            ?: (is_string($title ?? null) && trim($title) !== '' ? trim($title) : '')
            ?: (($headPageTitle ?? '') ?: __('Dashboard'));
        $tabSuffix = $schoolSetting->short_name ?? null ?: config('app.name');
    @endphp
    <title>{{ $tabTitle }} · {{ $tabSuffix }}</title>
    <link rel="icon" href="{{ $favicon }}">
    <link rel="shortcut icon" href="{{ $favicon }}">
    <script>
        (function() {
            try {
                var storedTheme = localStorage.getItem('school-theme');
                var preferredTheme = storedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.dataset.theme = preferredTheme;
                document.documentElement.classList.toggle('dark', preferredTheme === 'dark');
                document.documentElement.style.colorScheme = preferredTheme;
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('assets/dist/css/adminlte.min.css') }}">
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
    <!-- jQuery -->
    <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/backend_style.css') }}?v={{ @filemtime(public_path('assets/css/backend_style.css')) }}">
    <!-- Bootstrap Datepicker CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css"
        rel="stylesheet">

    <!-- Toastr 2.1.4 (the cdnjs "latest" URL is frozen at 2.1.3 and unmaintained) -->
    <link rel="stylesheet" href="{{ asset('assets/plugins/toastr/toastr.min.css') }}">
    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css">
    {{-- Moment.js, loaded once: the layout's date fields use it, and so does daterangepicker on the one page that loads it. --}}
    <script src="{{ asset('assets/plugins/moment/moment.min.js') }}"></script>

    @vite(['resources/css/admin.css'])

    <link rel="stylesheet" href="{{ asset('assets/css/admin-layout.css') }}?v={{ @filemtime(public_path('assets/css/admin-layout.css')) }}">
    @yield('styles')
</head>
