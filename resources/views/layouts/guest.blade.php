<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $appSettings->site_name ?? config('app.name', 'HMS Medicare') }}</title>
        @if(! empty($appSettings->favicon))
            <link rel="icon" href="{{ asset($appSettings->favicon) }}">
        @endif

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    </head>
    <body class="auth-page">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                    <div class="card auth-card">
                        <div class="card-header auth-card-header text-center">
                            @if (!empty($appSettings->logo))
                                <img src="{{ asset($appSettings->logo) }}" alt="Logo"
                                    class="mb-2 rounded-3 bg-white p-1" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                            @else
                                <div class="auth-brand-badge"><i class="bi bi-heart-pulse-fill"></i></div>
                            @endif
                            <h4 class="mb-1">{{ $appSettings->site_name ?? 'HMS Medicare' }}</h4>
                            <p class="mb-0 small opacity-75">Hospital Management &amp; Clinical Portal</p>
                        </div>
                        <div class="card-body p-4">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>
