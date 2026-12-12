@extends('layouts.admin')
@section('page', 'Tahun Ajaran '.$year->name)
@section('content')
<div class="mb-5 flex flex-wrap items-center gap-3">
    <a href="{{ route('admin.years.index') }}" class="btn btn-light"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Semua tahun</a>
    @unless ($year->is_active)
        <form method="POST" action="{{ route('admin.years.activate', $year) }}">@csrf<button class="btn btn-primary">Jadikan aktif</button></form>
    @else <span class="badge bg-emerald-100 text-emerald-800">Tahun ajaran aktif</span> @endunless
    <form method="POST" action="{{ route('admin.years.destroy', $year) }}" class="ml-auto" onsubmit="return confirm('Hapus tahun ajaran ini?')">@csrf @method('DELETE')<button class="btn btn-light text-red-600">Hapus</button></form>
</div>
@php $st = $year->registrationStatus(); @endphp
<form method="POST" action="{{ route('admin.years.update', $year) }}" class="card mb-5">
    @csrf @method('PUT')
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <h2 class="font-bold">Periode buka & tutup pendaftaran</h2>
        <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $st === 'open', 'bg-amber-100 text-amber-800' => $st === 'scheduled', 'bg-slate-200 text-slate-700' => $st === 'ended', 'bg-red-100 text-red-700' => $st === 'closed'])>{{ ['open' => 'Sedang dibuka', 'scheduled' => 'Terjadwal', 'ended' => 'Sudah berakhir', 'closed' => 'Ditutup manual'][$st] }}</span>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Dibuka mulai <span class="text-xs text-slate-400">(opsional)</span></label><input type="date" name="opens_on" value="{{ old('opens_on', $year->opens_on?->toDateString()) }}" class="field"></div>
        <div><label class="label">Ditutup setelah <span class="text-xs text-slate-400">(opsional)</span></label><input type="date" name="closes_on" value="{{ old('closes_on', $year->closes_on?->toDateString()) }}" class="field">@error('closes_on')<p class="err">{{ $message }}</p>@enderror</div>
        <label class="flex items-center gap-2 self-end pb-2.5 text-sm"><input type="checkbox" name="registration_open" value="1" @checked($year->registration_open)> Saklar pendaftaran aktif</label>
    </div>
    <p class="mt-2 text-xs text-slate-500">Pendaftaran menerima pendaftar baru bila saklar aktif <b>dan</b> hari ini berada di antara tanggal buka–tutup (jika diisi). Matikan saklar untuk menutup seketika, kapan pun.</p>
    <button class="btn btn-primary mt-3">Simpan periode</button>
</form>
@if ($notices)
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="mb-1 flex items-center gap-2 font-bold"><x-icon name="info" class="h-5 w-5" /> Periksa jadwal gelombang</p>
        <ul class="list-disc space-y-1 pl-6">@foreach ($notices as $n)<li>{{ $n }}</li>@endforeach</ul>
    </div>
@endif
@error('year')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

@php
    $feeRow = fn ($i, $f = []) => ['i' => $i, 'label' => $f['label'] ?? '', 'amount' => $f['amount'] ?? ''];
@endphp

<h2 class="mb-3 text-lg font-bold">Gelombang pendaftaran</h2>
<p class="mb-4 text-sm text-slate-500">Gelombang aktif ditentukan otomatis dari tanggal hari ini. Nominal kosong = <b>GRATIS</b>. Total dihitung otomatis.</p>

<div class="space-y-5">
@foreach ($year->waves as $w)
    <form method="POST" action="{{ route('admin.waves.update', $w) }}" class="card" x-data="{ fees: {{ \Illuminate\Support\Js::from(collect($w->fees)->map(fn ($f) => ['label' => $f['label'], 'amount' => $f['amount']])->values()) }} }">
        @csrf @method('PUT')
        @include('admin.years._wave_fields', ['w' => $w])
        <div class="mt-4 flex gap-2">
            <button class="btn btn-primary">Simpan</button>
            <button type="submit" form="del-{{ $w->id }}" class="btn btn-light text-red-600" onclick="return confirm('Hapus gelombang ini?')">Hapus</button>
        </div>
    </form>
    <form id="del-{{ $w->id }}" method="POST" action="{{ route('admin.waves.destroy', $w) }}" class="hidden">@csrf @method('DELETE')</form>
@endforeach

<form method="POST" action="{{ route('admin.waves.store', $year) }}" class="card border-dashed" x-data="{ fees: [{label: 'Pendaftaran siswa baru', amount: 100000}, {label: 'Daftar ulang', amount: ''}] }">
    @csrf
    <h3 class="mb-3 font-bold">+ Tambah gelombang</h3>
    @include('admin.years._wave_fields', ['w' => null])
    <button class="btn btn-dark mt-4">Tambah gelombang</button>
</form>
</div>

<hr class="my-10 border-slate-200">
<h2 class="mb-1 text-lg font-bold">Pilihan pendaftaran</h2>
<p class="mb-4 text-sm text-slate-500">Yang dipilih calon siswa di formulir (mis. FIKS, CADANGAN). Atur ke gelombang mana mereka masuk, potongan/voucher/beasiswa — strategi tiap tahun cukup diubah di sini. Pilihan ikut tersalin saat membuat tahun ajaran baru.</p>
<div class="mb-4 rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm text-slate-700"><b>Contoh pengaturan</b><ul class="mt-1 list-disc space-y-1 pl-5"><li>FIKS masuk Gelombang Khusus / gelombang sebelumnya, CADANGAN masuk gelombang saat mendaftar: FIKS = <i>Selalu gelombang pertama</i> atau <i>Gelombang sebelum yang berjalan</i>, CADANGAN = <i>Gelombang saat mendaftar</i>.</li><li>FIKS dapat potongan, CADANGAN tidak: keduanya <i>Gelombang saat mendaftar</i>, potongan hanya diisi pada FIKS.</li><li>Voucher berbatas waktu: isi kode voucher dan <i>Berlaku sampai</i>.</li></ul></div>
<div class="space-y-5">
@foreach ($year->options as $o)
    <form method="POST" action="{{ route('admin.options.update', $o) }}" class="card">
        @csrf @method('PUT')
        <p class="mb-3 text-xs text-slate-400">Kode internal: <code>{{ $o->code }}</code></p>
        @include('admin.years._option_fields', ['o' => $o])
        <div class="mt-4 flex gap-2">
            <button class="btn btn-primary">Simpan</button>
            <button type="submit" form="del-opt-{{ $o->id }}" class="btn btn-light text-red-600" onclick="return confirm('Hapus pilihan ini?')">Hapus</button>
        </div>
    </form>
    <form id="del-opt-{{ $o->id }}" method="POST" action="{{ route('admin.options.destroy', $o) }}" class="hidden">@csrf @method('DELETE')</form>
@endforeach
<form method="POST" action="{{ route('admin.options.store', $year) }}" class="card border-dashed">
    @csrf
    <h3 class="mb-3 font-bold">+ Tambah pilihan pendaftaran</h3>
    @include('admin.years._option_fields', ['o' => null])
    <button class="btn btn-dark mt-4">Tambah pilihan</button>
</form>
</div>
@endsection
