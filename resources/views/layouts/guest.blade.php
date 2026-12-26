<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <x-app-loader part="head" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-auth.bg-styles />
    </head>
    <body class="sips-auth-bg font-sans text-ink antialiased overflow-x-hidden">
        <x-app-loader />
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-6 sm:p-6">
            <div>
                <a href="/" class="inline-flex items-center rounded-xl bg-white/90 px-4 py-2 border border-[#DFE7E2] shadow-sm">
                    <x-application-logo class="h-12 w-auto" />
                </a>
            </div>

            <div class="sips-auth-card w-full sm:max-w-md mt-6 px-6 py-4 bg-white border border-[#DFE7E2] overflow-hidden rounded-card">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
