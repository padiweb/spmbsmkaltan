<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Models\Setting::get('school_name'))</title>
    <meta name="description" content="@yield('description', 'Penerimaan Peserta Didik Baru '.\App\Models\Setting::get('school_name'))">
    <meta property="og:title" content="@yield('title', \App\Models\Setting::get('school_name'))">
    <meta property="og:image" content="{{ asset('img/og-image-v4.jpg') }}">
    <link rel="icon" href="{{ asset('img/logosmk.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    @yield('body')
</body>
</html>
