<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>NextGig · Find jobs and hire talent</title>
        @php($summary = 'Find jobs by skill, compare matches and track applications. Post jobs and manage candidates on NextGig.')
        <meta name="description" content="{{ $summary }}">
        <meta property="og:title" content="NextGig · Find jobs and hire talent">
        <meta property="og:description" content="{{ $summary }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:image" content="{{ asset('apple-touch-icon.png') }}">
        <meta name="twitter:card" content="summary">
        @unless(request()->is('/', 'about', 'contact'))
            <meta name="robots" content="noindex,nofollow">
        @endunless

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#4f46e5">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />



        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class=" antialiased">
        @inertia
    </body>

</html>
