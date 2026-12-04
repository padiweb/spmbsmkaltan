@php use App\Models\Setting; use App\Support\Phone; @endphp
@extends('layouts.app')
@section('title', 'Bukti Pendaftaran '.$a->registration_no)
@section('body')
<div class="mx-auto my-6 max-w-2xl bg-white p-8 shadow ring-1 ring-slate-200 print:my-0 print:shadow-none print:ring-0">
    <div class="flex items-center gap-4 border-b-2 border-slate-800 pb-4">
        <img src="{{ asset('img/logosmk.png') }}" alt="" class="h-16">
        <div>
            <h1 class="text-xl font-extrabold uppercase">{{ Setting::get('school_name') }}</h1>
            <p class="text-xs text-slate-600">{{ Setting::get('school_address') }}</p>
        </div>
    </div>
    <h2 class="mt-5 text-center text-lg font-bold underline">BUKTI PENDAFTARAN PESERTA DIDIK BARU {{ $a->academicYear->name }}</h2>
    <p class="mt-1 text-center text-sm">No. Pendaftaran: <strong>{{ $a->registration_no }}</strong></p>

    <div class="mt-6 flex gap-5">
        <table class="flex-1 text-sm">
            @foreach ([
                'Nama lengkap' => $a->name, 'WhatsApp' => Phone::local($a->phone), 'Tanggal lahir' => $a->birth_date?->translatedFormat('j F Y'),
                'Jenis kelamin' => $a->gender, 'Asal sekolah' => $a->school_origin, 'Alamat' => $a->address, 'Jurusan' => $a->major?->name,
                'Orang tua' => $a->parent_name, 'WA orang tua' => Phone::local($a->parent_phone), 'Status seleksi' => $a->selectionLabel(), 'Gelombang' => $a->wave?->name ?? '—',
            ] as $k => $v)
                <tr class="align-top"><td class="w-36 py-1 text-slate-600">{{ $k }}</td><td class="py-1">: {{ $v }}</td></tr>
            @endforeach
        </table>
        @if ($a->photo_path)
            <img src="{{ auth('applicant')->check() ? route('portal.file', 'foto') : route('admin.applicants.file', [$a, 'foto']) }}" alt="Foto" class="h-40 w-30 rounded border object-cover" style="width:120px">
        @endif
    </div>

    <div class="mt-8 flex items-end justify-between text-sm">
        <div>
            @if ($a->isVerified())
                <span class="rounded border-2 border-emerald-600 px-3 py-1 font-bold text-emerald-700">TERVERIFIKASI</span>
                <p class="mt-1 text-xs text-slate-500">{{ $a->verified_at?->translatedFormat('j F Y H:i') }}</p>
            @else
                <span class="rounded border-2 border-amber-500 px-3 py-1 font-bold text-amber-600">MENUNGGU VERIFIKASI</span>
                <p class="mt-1 max-w-xs text-xs text-slate-500">Bukti sementara. Serahkan ijazah/SKL asli ke sekolah untuk diverifikasi.</p>
            @endif
        </div>
        <div class="text-center"><p>Panitia SPMB</p><div class="h-16"></div><p class="border-t border-slate-400 px-6 pt-1">(............................)</p></div>
    </div>
    <p class="mt-6 text-xs text-slate-400">Dicetak {{ now()->translatedFormat('j F Y H:i') }}</p>
    <button onclick="window.print()" class="btn btn-primary no-print mt-4">Cetak</button>
</div>
@endsection
