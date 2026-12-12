@extends('layouts.admin')
@section('page', 'Pilihan Pendaftaran '.$year->name)
@section('content')
<div class="mb-5 flex flex-wrap items-center gap-3">
    <a href="{{ route('admin.years.index') }}" class="btn btn-light"><x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Semua tahun</a>
    @if ($year->is_active)<span class="badge bg-emerald-100 text-emerald-800">Tahun ajaran aktif</span>@endif
</div>
@include('admin.years._tabs', ['active' => 'options'])
@error('year')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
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
