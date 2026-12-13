@extends('layouts.admin')
@section('page', 'Jurusan')
@section('actions')<a href="{{ route('admin.majors.create') }}" class="btn btn-primary">+ Tambah jurusan</a>@endsection
@section('content')
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead><tr><th class="th w-16">Urut</th><th class="th">Jurusan</th><th class="th">Status</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($majors as $m)
        <tr>
            <td class="td tabular-nums text-slate-400">{{ $m->sort }}</td>
            <td class="td"><a href="{{ route('admin.majors.edit', $m) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $m->name }}</a> <span class="badge ml-1 bg-brand-50 text-brand-700">{{ $m->code }}</span>@if ($m->tagline)<p class="sub">{{ $m->tagline }}</p>@endif</td>
            <td class="td"><span @class(['badge', 'bg-emerald-100 text-emerald-800' => $m->is_active, 'bg-slate-100 text-slate-600' => ! $m->is_active])>{{ $m->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="td"><div class="row-actions"><a href="{{ route('admin.majors.edit', $m) }}" class="act">Ubah</a>
                <form method="POST" action="{{ route('admin.majors.destroy', $m) }}" onsubmit="return confirm('Hapus jurusan? Pendaftar lama tidak ikut terhapus.')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form></div></td>
        </tr>
    @endforeach
    </tbody></table></div>
@endsection
