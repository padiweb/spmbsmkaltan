@extends('layouts.admin')
@section('page', 'Beasiswa')
@section('content')
<a href="{{ route('admin.scholarships.create') }}" class="btn btn-primary mb-4">+ Tambah beasiswa</a>
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead class="bg-slate-50"><tr><th class="th">Urut</th><th class="th">Nama</th><th class="th">Sorotan</th><th class="th">Aktif</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($items as $s)
        <tr><td class="td">{{ $s->sort }}</td><td class="td font-medium">{{ $s->title }}</td><td class="td">{{ $s->highlight }}</td><td class="td">{{ $s->is_active ? 'Ya' : 'Tidak' }}</td>
        <td class="td flex justify-end gap-2"><a href="{{ route('admin.scholarships.edit', $s) }}" class="btn btn-light !py-1.5">Ubah</a>
        <form method="POST" action="{{ route('admin.scholarships.destroy', $s) }}" onsubmit="return confirm('Hapus beasiswa ini?')">@csrf @method('DELETE')<button class="btn btn-light !py-1.5 text-red-600">Hapus</button></form></td></tr>
    @endforeach
    </tbody></table></div>
@endsection
