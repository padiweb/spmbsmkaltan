@extends('layouts.admin')
@section('page', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card max-w-md space-y-4">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div><label class="label">Nama</label><input name="name" value="{{ old('name', $user->name) }}" class="field" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Username</label><input name="username" value="{{ old('username', $user->username) }}" class="field" required autocomplete="off">@error('username')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Peran</label><select name="role" class="field"><option value="staff" @selected(old('role', $user->role) === 'staff')>Panitia</option><option value="admin" @selected(old('role', $user->role) === 'admin')>Administrator</option></select>@error('role')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '' }}</label><input type="password" name="password" class="field" autocomplete="new-password" @required(! $user->exists)><p class="mt-1 text-xs text-slate-500">Minimal 8 karakter, huruf dan angka.</p>@error('password')<p class="err">{{ $message }}</p>@enderror</div>
    @if ($user->exists)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Akun aktif</label>@endif
    <div class="flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.users.index') }}" class="btn btn-light">Batal</a></div>
</form>
@endsection
