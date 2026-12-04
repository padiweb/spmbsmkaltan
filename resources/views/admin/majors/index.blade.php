@extends('layouts.admin')
@section('page', 'Jurusan')
@section('content')
<a href="{{ route('admin.majors.create') }}" class="btn btn-primary mb-4">+ Tambah jurusan</a>
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead class="bg-slate-50"><tr><th class="th">Urut</th><th class="th">Kode</th><th class="th">Nama</th><th class="th">Aktif</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($majors as $m)
        <tr><td class="td">{{ $m->sort }}</td><td class="td font-bold">{{ $m->code }}</td><td class="td">{{ $m->name }}</td><td class="td">{{ $m->is_active ? 'Ya' : 'Tidak' }}</td>
        <td class="td flex justify-end gap-2"><a href="{{ route('admin.majors.edit', $m) }}" class="btn btn-light !py-1.5">Ubah</a>
        <form method="POST" action="{{ route('admin.majors.destroy', $m) }}" onsubmit="return confirm('Hapus jurusan? Pendaftar lama tidak ikut terhapus.')">@csrf @method('DELETE')<button class="btn btn-light !py-1.5 text-red-600">Hapus</button></form></td></tr>
    @endforeach
    </tbody></table></div>
@endsection
