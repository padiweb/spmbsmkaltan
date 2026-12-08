@extends('layouts.app')
@section('title', 'Verifikasi Dokumen Pendaftaran — '.$school)
@section('body')
<main class="grid min-h-screen place-items-center bg-slate-50 p-4">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
        <div class="bg-brand-700 p-6 text-center text-white">
            <img src="{{ asset('img/logosmk.png') }}" alt="" class="mx-auto h-14 object-contain">
            <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-brand-100">Verifikasi Dokumen</p>
            <h1 class="text-lg font-bold">{{ $school }}</h1>
        </div>
        <div class="p-6">
            <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-4 text-emerald-800">
                <x-icon name="shield-check" class="h-8 w-8 shrink-0" />
                <div><p class="font-bold">Dokumen tercatat di sistem SPMB</p><p class="text-xs">Bukti pendaftaran ini asli dan diterbitkan oleh {{ $school }}.</p></div>
            </div>
            <dl class="mt-5 space-y-3 text-sm">
                @foreach ([
                    'No. Pendaftaran' => $a->registration_no, 'Nama' => $a->maskedName(), 'Tahun ajaran' => $a->academicYear->name,
                    'Jurusan' => $a->major?->name ?? '—', 'Gelombang' => $a->wave?->name ?? '—', 'Status' => $a->statusLabel(),
                    'Daftar ulang' => $a->reenrolled_at ? 'Sudah' : 'Belum',
                ] as $k => $v)
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $k }}</dt><dd class="text-right font-semibold">{{ $v }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-5 text-xs leading-relaxed text-slate-400">Demi privasi, nama disamarkan dan data pribadi lainnya tidak ditampilkan. Panitia yang sudah login akan melihat data lengkap saat memindai QR ini.</p>
            <a href="{{ route('home') }}" class="btn btn-light mt-5 w-full">Ke beranda SPMB</a>
        </div>
    </div>
</main>
@endsection
