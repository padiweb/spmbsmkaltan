@extends('layouts.admin')
@section('page', 'Pengguna Admin')
@section('content')
<a href="{{ route('admin.users.create') }}" class="btn btn-primary mb-4">+ Tambah pengguna</a>
@error('user')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead class="bg-slate-50"><tr><th class="th">Nama</th><th class="th">Username</th><th class="th">Peran</th><th class="th">Aktif</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($users as $u)
        <tr><td class="td font-medium">{{ $u->name }}</td><td class="td">{{ $u->username }}</td><td class="td">{{ $u->role === 'admin' ? 'Administrator' : 'Panitia' }}</td><td class="td">{{ $u->is_active ? 'Ya' : 'Tidak' }}</td>
        <td class="td flex justify-end gap-2"><a href="{{ route('admin.users.edit', $u) }}" class="btn btn-light !py-1.5">Ubah</a>
        @if ($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="btn btn-light !py-1.5 text-red-600">Hapus</button></form>@endif</td></tr>
    @endforeach
    </tbody></table></div>
<p class="mt-3 text-sm text-slate-500"><b>Administrator</b>: akses penuh. <b>Panitia</b>: hanya pendaftar & siaran WhatsApp.</p>
@endsection
