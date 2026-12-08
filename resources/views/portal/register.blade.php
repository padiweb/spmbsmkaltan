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
        <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50 px-6 py-3 text-xs font-semibold">
            <span class="flex items-center gap-1.5 text-brand-700"><span class="grid h-5 w-5 place-items-center rounded-full bg-brand-700 text-[10px] text-white">1</span> Buat akun</span>
            <span class="h-px flex-1 bg-slate-300"></span>
            <span class="flex items-center gap-1.5 text-slate-500"><span class="grid h-5 w-5 place-items-center rounded-full bg-slate-300 text-[10px] text-white">2</span> Isi formulir</span>
        </div>
        @if (! $open)
            <div class="p-7 text-center text-slate-600">{{ $year?->closedMessage() ?? 'Pendaftaran saat ini ditutup.' }} Pantau informasi terbaru di beranda.<br><a href="{{ route('home') }}" class="btn btn-light mt-4">Kembali</a></div>
        @else
        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4 p-7" novalidate data-live x-data="{ show: false }">
            @csrf
            <div data-summary hidden class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                <p class="font-bold">Ada <span data-summary-count>0</span> isian yang perlu diperbaiki</p><ul class="mt-1 list-disc space-y-0.5 pl-5"></ul>
            </div>
            <x-input name="name" label="Nama lengkap siswa" rules="required|min:3|max:120" placeholder="Sesuai ijazah" autocomplete="name" />
            <x-input name="phone" type="tel" label="Nomor WhatsApp aktif" rules="required|phone" :phone="true" placeholder="08xxxxxxxxxx" hint="Dipakai sebagai username login dan untuk notifikasi." />
            <x-input name="phone_confirmation" type="tel" label="Ulangi nomor WhatsApp" rules="required|same:phone" placeholder="Ketik ulang nomor di atas" />
            <div>
                <label class="label" for="f-password">Buat password</label>
                <div class="relative">
                    <input id="f-password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" class="field pr-20" placeholder="Minimal 6 karakter" data-rules="required|min:6" data-label="Password" @if($errors->has('password')) data-state="invalid" @endif>
                    <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 px-1 text-xs font-semibold text-brand-600" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                </div>
                <p class="err" data-error-for="password" role="alert" @unless($errors->has('password')) hidden @endunless>{{ $errors->first('password') }}</p>
            </div>
            <button data-submit data-busy="Membuat akun…" class="btn btn-primary w-full py-3">BUAT AKUN</button>
            <p class="rounded-lg bg-sky-50 p-3 text-center text-xs text-sky-700"><b>Membuat akun belum berarti terdaftar.</b> Setelah ini Anda langsung diarahkan ke formulir (tanpa login lagi) dan wajib mengisinya sampai selesai. Catat password Anda — password tidak dikirim lewat WhatsApp.</p>
            <p class="text-center"><a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-brand-700"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Kembali ke beranda</a></p>
        </form>
        @endif
    </div>
</main>
@endsection
