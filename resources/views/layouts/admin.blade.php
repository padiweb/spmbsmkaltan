@extends('layouts.app')
@section('title', trim($__env->yieldContent('page')).' — Admin SPMB')
@section('body')
@php
    $nav = [
        ['admin.dashboard', 'Dashboard', false],
        ['admin.applicants.index', 'Pendaftar', false],
        ['admin.checkin', 'Daftar Ulang (Scan QR)', false],
        ['admin.broadcasts.index', 'Siaran WhatsApp', false],
        ['admin.years.index', 'Tahun Ajaran & Gelombang', true],
        ['admin.majors.index', 'Jurusan', true],
        ['admin.facilities.index', 'Fasilitas', true],
        ['admin.scholarships.index', 'Beasiswa', true],
        ['admin.settings', 'Pengaturan Situs', true],
        ['admin.users.index', 'Pengguna', true],
        ['admin.account', 'Akun Saya', false],
    ];
    $isAdmin = auth()->user()->isAdmin();
@endphp
<div class="min-h-screen md:flex" x-data="{ side: false }">
    <aside class="no-print fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto bg-slate-900 p-4 text-slate-300 transition md:static md:translate-x-0" :class="side && '!translate-x-0'">
        <div class="mb-6 flex items-center gap-3 px-2">
            <img src="{{ asset('img/logosmk.png') }}" class="h-9 w-9 rounded bg-white p-0.5 object-contain" alt="">
            <div><p class="text-sm font-bold text-white">Admin SPMB</p><p class="text-xs text-slate-400">{{ auth()->user()->name }}</p></div>
        </div>
        <nav class="space-y-1 text-sm">
            @foreach ($nav as [$route, $label, $adminOnly])
                @continue($adminOnly && ! $isAdmin)
                <a href="{{ route($route) }}" @class(['block rounded-lg px-3 py-2 hover:bg-slate-800', 'bg-brand-700 text-white' => request()->routeIs(preg_replace('/\.(index)$/', '.*', $route))])>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="mt-6 border-t border-slate-800 pt-4 text-sm">
            <a href="{{ route('home') }}" target="_blank" class="block rounded-lg px-3 py-2 hover:bg-slate-800"><span class="inline-flex items-center gap-1.5">Lihat situs <x-icon name="external" class="h-4 w-4" /></span></a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-red-300 hover:bg-slate-800">Keluar</button></form>
        </div>
    </aside>
    <div class="min-w-0 flex-1">
        <header class="no-print flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 md:hidden">
            <button @click="side = !side" class="rounded p-1" aria-label="Menu"><svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <span class="font-bold">@yield('page')</span>
        </header>
        <main class="mx-auto max-w-6xl p-4 md:p-8">
            <h1 class="mb-5 hidden text-2xl font-extrabold md:block">@yield('page')</h1>
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
@endsection
