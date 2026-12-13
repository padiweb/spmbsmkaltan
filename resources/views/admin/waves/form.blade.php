@extends('layouts.admin')
@section('page', $wave->exists ? 'Ubah Gelombang' : 'Tambah Gelombang')
@section('content')
@php
    $feeRows = old('fees', $wave->exists ? collect($wave->fees)->map(fn ($f) => ['label' => $f['label'], 'amount' => $f['amount']])->values()->all() : [['label' => 'Pendaftaran siswa baru', 'amount' => 100000], ['label' => 'Daftar ulang', 'amount' => '']]);
@endphp
<a href="{{ route('admin.years.show', $year) }}" class="mb-4 inline-flex items-center gap-1 text-[13px] font-semibold text-slate-500 hover:text-brand-700"><x-icon name="arrow-right" class="h-3.5 w-3.5 rotate-180" /> Gelombang {{ $year->name }}</a>
<form method="POST" action="{{ $wave->exists ? route('admin.waves.update', $wave) : route('admin.waves.store', $year) }}" class="card max-w-5xl" x-data="{ fees: {{ \Illuminate\Support\Js::from($feeRows) }} }">
    @csrf @if ($wave->exists) @method('PUT') @endif
    @php $w = $wave->exists ? $wave : null; @endphp
    @include('admin.years._wave_fields', ['w' => $w])
    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.years.show', $year) }}" class="btn btn-light">Batal</a>
        @if ($wave->exists)<button type="submit" form="del-wave" class="act act-danger ml-auto" onclick="return confirm('Hapus gelombang ini?')">Hapus gelombang</button>@endif
    </div>
</form>
@if ($wave->exists)<form id="del-wave" method="POST" action="{{ route('admin.waves.destroy', $wave) }}" class="hidden">@csrf @method('DELETE')</form>@endif
@endsection
