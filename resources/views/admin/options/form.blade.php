@extends('layouts.admin')
@section('page', $o->exists ? 'Ubah Pilihan Pendaftaran' : 'Tambah Pilihan Pendaftaran')
@section('content')
<a href="{{ route('admin.years.options', $year) }}" class="mb-4 inline-flex items-center gap-1 text-[13px] font-semibold text-slate-500 hover:text-brand-700"><x-icon name="arrow-right" class="h-3.5 w-3.5 rotate-180" /> Pilihan pendaftaran {{ $year->name }}</a>
<form method="POST" action="{{ $o->exists ? route('admin.options.update', $o) : route('admin.options.store', $year) }}" class="card max-w-5xl">
    @csrf @if ($o->exists) @method('PUT') @endif
    @if ($o->exists)<p class="mb-3 text-xs text-slate-400">Kode internal: <code>{{ $o->code }}</code></p>@endif
    @include('admin.years._option_fields', ['o' => $o->exists ? $o : null])
    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('admin.years.options', $year) }}" class="btn btn-light">Batal</a>
        @if ($o->exists)<button type="submit" form="del-opt" class="act act-danger ml-auto" onclick="return confirm('Hapus pilihan ini?')">Hapus pilihan</button>@endif
    </div>
</form>
@if ($o->exists)<form id="del-opt" method="POST" action="{{ route('admin.options.destroy', $o) }}" class="hidden">@csrf @method('DELETE')</form>@endif
@endsection
