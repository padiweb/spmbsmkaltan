@extends('layouts.admin')
@section('page', 'Beasiswa')
@section('actions')<a href="{{ route('admin.scholarships.create') }}" class="btn btn-primary">+ Tambah beasiswa</a>@endsection
@section('content')
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead><tr><th class="th w-16">Urut</th><th class="th">Beasiswa</th><th class="th hidden sm:table-cell">Sorotan</th><th class="th">Status</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($items as $s)
        <tr>
            <td class="td tabular-nums text-slate-400">{{ $s->sort }}</td>
            <td class="td"><a href="{{ route('admin.scholarships.edit', $s) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $s->title }}</a><p class="sub sm:hidden">{{ $s->highlight }}</p></td>
            <td class="td hidden sm:table-cell">{{ $s->highlight }}</td>
            <td class="td"><span @class(['badge', 'bg-emerald-100 text-emerald-800' => $s->is_active, 'bg-slate-100 text-slate-600' => ! $s->is_active])>{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="td"><div class="row-actions"><a href="{{ route('admin.scholarships.edit', $s) }}" class="act">Ubah</a>
                <form method="POST" action="{{ route('admin.scholarships.destroy', $s) }}" onsubmit="return confirm('Hapus beasiswa ini?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form></div></td>
        </tr>
    @endforeach
    </tbody></table></div>
@endsection
