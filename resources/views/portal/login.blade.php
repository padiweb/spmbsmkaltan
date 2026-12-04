@extends('layouts.app')
@section('title', 'Masuk — '.\App\Models\Setting::get('school_name'))
@section('body')
<main class="grid min-h-screen place-items-center p-4">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="bg-brand-700 p-6 text-center text-white">
            <img src="{{ asset('img/logosmk.png') }}" alt="" class="mx-auto h-16 object-contain">
            <h1 class="mt-2 text-xl font-bold">Pendaftaran Online</h1>
            <p class="text-sm text-brand-100">{{ \App\Models\Setting::get('school_name') }} @if($year) · {{ $year->name }} @endif</p>
        </div>
        <div class="grid grid-cols-2 border-b border-slate-100 text-center text-sm font-bold">
            <span class="border-b-2 border-brand-700 bg-brand-50 py-3 text-brand-700">LOGIN</span>
            <a href="{{ route('register') }}" class="py-3 text-slate-400 hover:bg-slate-50">BUAT AKUN</a>
        </div>
        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4 p-7">
            @csrf
            @error('phone')<div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>@enderror
            <div>
                <label class="label" for="phone">Nomor WhatsApp</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="username" value="{{ old('phone') }}" class="field" placeholder="08xxxxxxxxxx" required autofocus>
            </div>
            <div x-data="{ show: false }">
                <label class="label" for="password">Password</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" class="field pr-16" required>
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 text-xs font-semibold text-slate-500" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                </div>
            </div>
            <button class="btn btn-primary w-full py-3">LOGIN PENDAFTARAN</button>
            <p class="text-center text-xs text-slate-500">Lupa password? Hubungi panitia via WhatsApp {{ \App\Models\Setting::get('contact_phone') }}.</p>
            <p class="text-center"><a href="{{ route('home') }}" class="text-sm text-slate-500 hover:text-brand-700">← Kembali ke beranda</a></p>
        </form>
    </div>
</main>
@endsection
