@extends('layouts.admin')
@section('page', $item->exists ? 'Ubah Beasiswa' : 'Tambah Beasiswa')
@section('content')
<form method="POST" action="{{ $item->exists ? route('admin.scholarships.update', $item) : route('admin.scholarships.store') }}" class="card max-w-xl space-y-4">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div><label class="label">Nama beasiswa</label><input name="title" value="{{ old('title', $item->title) }}" class="field" required></div>
    <div><label class="label">Sorotan singkat</label><input name="highlight" value="{{ old('highlight', $item->highlight) }}" class="field" placeholder="Potongan 50%"></div>
    <div><label class="label">Deskripsi</label><textarea name="description" rows="3" class="field">{{ old('description', $item->description) }}</textarea></div>
    <div><label class="label">Manfaat <span class="text-xs text-slate-400">(satu per baris)</span></label><textarea name="benefits" rows="4" class="field">{{ old('benefits', $item->benefits) }}</textarea></div>
    <div class="flex items-center gap-6"><div class="w-28"><label class="label">Urutan</label><input type="number" name="sort" value="{{ old('sort', $item->sort ?? 0) }}" class="field"></div>
    <label class="mt-6 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))> Tampilkan di beranda</label></div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.scholarships.index') }}" class="btn btn-light">Batal</a></div>
</form>
@endsection
