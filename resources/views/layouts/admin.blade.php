@extends('layouts.app')
@section('title', trim($__env->yieldContent('page')).' — Admin SPMB')
@section('body')
@php
    $isAdmin = auth()->user()->isAdmin();
    $groups = [
        'Penerimaan' => [
            ['admin.dashboard', 'Dashboard', 'home', false],
            ['admin.applicants.index', 'Pendaftar', 'users', false],
            ['admin.checkin', 'Daftar ulang', 'qr', false],
            ['admin.broadcasts.index', 'Siaran WhatsApp', 'chat', false],
        ],
        'Data sekolah' => [
            ['admin.years.index', 'Tahun ajaran & gelombang', 'calendar', true],
            ['admin.majors.index', 'Jurusan', 'academic-cap', true],
            ['admin.facilities.index', 'Fasilitas', 'photo', true],
            ['admin.scholarships.index', 'Beasiswa', 'gift', true],
        ],
        'Sistem' => [
            ['admin.settings', 'Pengaturan situs', 'cog', true],
            ['admin.users.index', 'Pengguna', 'shield-check', true],
            ['admin.account', 'Akun saya', 'user', false],
        ],
    ];
    $user = auth()->user();
@endphp
<div class="admin-shell min-h-screen bg-[#f4f5f8]" x-data="{ side: false }" @keydown.escape.window="side = false">
    <div x-show="side" x-cloak x-transition.opacity class="no-print fixed inset-0 z-30 bg-slate-900/50 md:hidden" @click="side = false"></div>

    <aside class="no-print fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-brand-800 text-blue-100/80 transition-transform duration-200 md:translate-x-0" :class="side && '!translate-x-0'">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <img src="{{ asset('img/logosmk.png') }}" class="h-8 w-8 object-contain" alt="">
            <div class="min-w-0 leading-tight"><p class="truncate text-sm font-bold text-white">SMK Alhikmah Tanon</p><p class="text-xs text-blue-200/60">SPMB Online</p></div>
        </div>
        <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto px-3 py-4 text-sm">
            @foreach ($groups as $title => $items)
                @php $items = array_filter($items, fn ($i) => $isAdmin || ! $i[3]); @endphp
                @continue(! $items)
                <div>
                    <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-blue-200/45">{{ $title }}</p>
                    @foreach ($items as [$route, $label, $icon])
                        @php $on = request()->routeIs(preg_replace('/\.(index)$/', '.*', $route)); @endphp
                        <a href="{{ route($route) }}" @class(['relative flex items-center gap-3 rounded-md px-3 py-2 transition', 'bg-white/10 font-semibold text-white' => $on, 'hover:bg-white/5 hover:text-white' => ! $on])>
                            @if ($on)<span class="absolute inset-y-1.5 left-0 w-0.5 rounded-full bg-accent"></span>@endif
                            <x-icon :name="$icon" class="h-[18px] w-[18px] shrink-0 {{ $on ? 'text-accent' : 'text-blue-200/60' }}" />{{ $label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-white/10 p-3 text-sm">
            <div class="mb-2 flex items-center gap-3 px-2 py-1.5">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/10 text-xs font-bold text-white">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0 leading-tight"><p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p><p class="text-xs text-blue-200/55">{{ $isAdmin ? 'Administrator' : 'Panitia' }}</p></div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('home') }}" target="_blank" class="flex flex-1 items-center justify-center gap-1.5 rounded-md px-3 py-2 hover:bg-white/5 hover:text-white"><x-icon name="external" class="h-4 w-4" />Situs</a>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">@csrf<button class="flex w-full items-center justify-center gap-1.5 rounded-md px-3 py-2 hover:bg-white/5 hover:text-white"><x-icon name="logout" class="h-4 w-4" />Keluar</button></form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 md:pl-64">
        <header class="no-print sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-4 md:h-16 md:px-8">
            <button @click="side = true" class="-ml-1 rounded-md p-2 text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Buka menu"><x-icon name="bars" class="h-5 w-5" /></button>
            <h1 class="truncate text-base font-bold text-slate-900 md:text-lg">@yield('page')</h1>
            @hasSection('actions')<div class="ml-auto flex items-center gap-2">@yield('actions')</div>@endif
        </header>
        <main class="w-full p-4 md:px-6 md:py-6 lg:px-8">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
@endsection
