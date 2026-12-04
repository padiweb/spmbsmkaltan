@extends('layouts.admin')
@section('page', $major->exists ? 'Ubah Jurusan' : 'Tambah Jurusan')
@section('content')
<form method="POST" action="{{ $major->exists ? route('admin.majors.update', $major) : route('admin.majors.store') }}" class="card max-w-xl space-y-4">
    @csrf @if ($major->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Kode</label><input name="code" value="{{ old('code', $major->code) }}" class="field" required></div>
        <div class="sm:col-span-2"><label class="label">Nama jurusan</label><input name="name" value="{{ old('name', $major->name) }}" class="field" required></div>
    </div>
    <div><label class="label">Tagline</label><input name="tagline" value="{{ old('tagline', $major->tagline) }}" class="field"></div>
    <div><label class="label">Deskripsi</label><textarea name="description" rows="3" class="field">{{ old('description', $major->description) }}</textarea></div>
    <div><label class="label">Gambar <span class="text-xs text-slate-400">(path di folder public, mis. img/tkj.jpg)</span></label><input name="image" value="{{ old('image', $major->image) }}" class="field"></div>
    <div class="flex items-center gap-6"><div class="w-28"><label class="label">Urutan</label><input type="number" name="sort" value="{{ old('sort', $major->sort ?? 0) }}" class="field"></div>
    <label class="mt-6 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $major->is_active))> Aktif (bisa dipilih pendaftar)</label></div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.majors.index') }}" class="btn btn-light">Batal</a></div>
</form>
@endsection
