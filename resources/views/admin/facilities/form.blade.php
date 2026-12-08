@extends('layouts.admin')
@section('page', $item->exists ? 'Ubah Fasilitas' : 'Tambah Fasilitas')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('admin.facilities.update', $item) : route('admin.facilities.store') }}" class="card max-w-xl space-y-4">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div><label class="label">Nama fasilitas</label><input name="name" value="{{ old('name', $item->name) }}" class="field" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Keterangan singkat</label><textarea name="description" rows="2" class="field">{{ old('description', $item->description) }}</textarea>@error('description')<p class="err">{{ $message }}</p>@enderror</div>
    <x-photo-field name="image" label="Foto" :current="$item->image" />
    <div class="flex items-center gap-6">
        <div class="w-28"><label class="label">Urutan</label><input type="number" name="sort" value="{{ old('sort', $item->sort ?? 0) }}" class="field"></div>
        <label class="mt-6 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))> Tampilkan di beranda</label>
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.facilities.index') }}" class="btn btn-light">Batal</a></div>
</form>
@endsection
