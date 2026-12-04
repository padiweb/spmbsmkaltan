@extends('layouts.admin')
@section('page', 'Akun Saya')
@section('content')
<form method="POST" action="{{ route('admin.account.update') }}" class="card max-w-md space-y-4">
    @csrf @method('PUT')
    <h2 class="font-bold">Ganti password</h2>
    <div><label class="label">Password saat ini</label><input type="password" name="current_password" class="field" required></div>
    <div><label class="label">Password baru</label><input type="password" name="password" class="field" required><p class="mt-1 text-xs text-slate-500">Minimal 8 karakter, mengandung huruf dan angka.</p></div>
    <div><label class="label">Ulangi password baru</label><input type="password" name="password_confirmation" class="field" required></div>
    <button class="btn btn-primary">Simpan</button>
</form>
@endsection
