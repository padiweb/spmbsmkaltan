@extends('layouts.admin')
@section('page', 'Tahun Ajaran '.$year->name)
@section('content')
<div class="mb-5 flex flex-wrap items-center gap-3">
    <a href="{{ route('admin.years.index') }}" class="btn btn-light">← Semua tahun</a>
    @unless ($year->is_active)
        <form method="POST" action="{{ route('admin.years.activate', $year) }}">@csrf<button class="btn btn-primary">Jadikan aktif</button></form>
    @else <span class="badge bg-emerald-100 text-emerald-800">Tahun ajaran aktif</span> @endunless
    <form method="POST" action="{{ route('admin.years.update', $year) }}" class="flex items-center gap-2">
        @csrf @method('PUT')
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="registration_open" value="1" @checked($year->registration_open) onchange="this.form.submit()"> Pendaftaran dibuka</label>
    </form>
    <form method="POST" action="{{ route('admin.years.destroy', $year) }}" class="ml-auto" onsubmit="return confirm('Hapus tahun ajaran ini?')">@csrf @method('DELETE')<button class="btn btn-light text-red-600">Hapus</button></form>
</div>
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
@endsection
