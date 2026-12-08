@extends('layouts.app')
@section('title', 'Masuk — '.\App\Models\Setting::get('school_name'))
@section('body')
<main class="grid min-h-screen place-items-center p-4">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="bg-brand-700 p-6 text-center text-white">
            <img src="{{ asset('img/logosmk.png') }}" alt="" class="mx-auto h-16 object-contain">
            <h1 class="mt-2 text-xl font-bold">Masuk</h1>
            <p class="text-sm text-brand-100">{{ \App\Models\Setting::get('school_name') }} @if($year) · SPMB {{ $year->name }} @endif</p>
        </div>
        <div class="grid grid-cols-2 border-b border-slate-100 text-center text-sm font-bold">
            <span class="border-b-2 border-brand-700 bg-brand-50 py-3 text-brand-700">LOGIN</span>
            <a href="{{ route('register') }}" class="py-3 text-slate-400 hover:bg-slate-50">BUAT AKUN</a>
        </div>
        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4 p-7">
            @csrf
            @error('login')<div class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"><x-icon name="x-mark" class="mt-0.5 h-4 w-4 shrink-0" />{{ $message }}</div>@enderror
            <div>
                <label class="label" for="login">Nomor WhatsApp atau username</label>
                <input id="login" name="login" type="text" autocomplete="username" value="{{ old('login') }}" class="field" placeholder="08xxxxxxxxxx" required autofocus>
                <p class="mt-1 text-xs text-slate-500">Calon siswa memakai nomor WhatsApp. Panitia/admin memakai username.</p>
            </div>
            <div x-data="{ show: false }">
                <label class="label" for="password">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" class="field pr-20" required>
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 px-1 text-xs font-semibold text-brand-600" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-brand-700"> Ingat saya di perangkat ini</label>
            <button class="btn btn-primary w-full py-3">MASUK</button>
            <p class="text-center text-xs text-slate-500">Lupa password? Hubungi panitia via WhatsApp {{ \App\Models\Setting::get('contact_phone') }}.</p>
            <p class="text-center"><a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-brand-700"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Kembali ke beranda</a></p>
        </form>
    </div>
</main>
@endsection
