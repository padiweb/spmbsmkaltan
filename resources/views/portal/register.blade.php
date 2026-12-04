@extends('layouts.app')
@section('title', 'Buat Akun — '.\App\Models\Setting::get('school_name'))
@section('body')
<main class="grid min-h-screen place-items-center p-4">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="bg-brand-700 p-6 text-center text-white">
            <img src="{{ asset('img/logosmk.png') }}" alt="" class="mx-auto h-16 object-contain">
            <h1 class="mt-2 text-xl font-bold">Buat Akun Pendaftaran</h1>
            <p class="text-sm text-brand-100">{{ \App\Models\Setting::get('school_name') }} @if($year) · {{ $year->name }} @endif</p>
        </div>
        <div class="grid grid-cols-2 border-b border-slate-100 text-center text-sm font-bold">
            <a href="{{ route('login') }}" class="py-3 text-slate-400 hover:bg-slate-50">LOGIN</a>
            <span class="border-b-2 border-brand-700 bg-brand-50 py-3 text-brand-700">BUAT AKUN</span>
        </div>
        @if (! $open)
            <div class="p-7 text-center text-slate-600">Pendaftaran saat ini ditutup. Pantau informasi terbaru di beranda.<br><a href="{{ route('home') }}" class="btn btn-light mt-4">Kembali</a></div>
        @else
        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4 p-7" x-data="{ show: false }">
            @csrf
            <div>
                <label class="label" for="name">Nama lengkap siswa</label>
                <input id="name" name="name" value="{{ old('name') }}" class="field" placeholder="Sesuai ijazah" required maxlength="120">
                @error('name')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="phone">Nomor WhatsApp aktif</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" class="field" placeholder="08xxxxxxxxxx" required>
                @error('phone')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="phone_confirmation">Ulangi nomor WhatsApp</label>
                <input id="phone_confirmation" name="phone_confirmation" type="tel" inputmode="numeric" value="{{ old('phone_confirmation') }}" class="field" required>
            </div>
            <div>
                <label class="label" for="password">Buat password</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" class="field pr-16" placeholder="Minimal 6 karakter" required minlength="6">
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 text-xs font-semibold text-slate-500" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                </div>
                @error('password')<p class="err">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary w-full py-3">BUAT AKUN</button>
            <p class="rounded-lg bg-sky-50 p-3 text-center text-xs text-sky-700">Setelah akun dibuat, Anda langsung masuk dan bisa mengisi formulir pendaftaran. Catat password Anda — password tidak dikirim lewat WhatsApp.</p>
            <p class="text-center"><a href="{{ route('home') }}" class="text-sm text-slate-500 hover:text-brand-700">← Kembali ke beranda</a></p>
        </form>
        @endif
    </div>
</main>
@endsection
