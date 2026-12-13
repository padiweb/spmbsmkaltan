@extends('layouts.admin')
@section('page', 'Pengguna')
@section('actions')<a href="{{ route('admin.users.create') }}" class="btn btn-primary">+ Tambah pengguna</a>@endsection
@section('content')
@error('user')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
<div class="card overflow-x-auto !p-0"><table class="w-full">
    <thead><tr><th class="th">Pengguna</th><th class="th">Peran</th><th class="th">Status</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-slate-100">
    @foreach ($users as $u)
        <tr>
            <td class="td"><a href="{{ route('admin.users.edit', $u) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $u->name }}</a><p class="sub">{{ $u->username }}</p></td>
            <td class="td">{{ $u->role === 'admin' ? 'Administrator' : 'Panitia' }}</td>
            <td class="td"><span @class(['badge', 'bg-emerald-100 text-emerald-800' => $u->is_active, 'bg-slate-100 text-slate-600' => ! $u->is_active])>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="td"><div class="row-actions"><a href="{{ route('admin.users.edit', $u) }}" class="act">Ubah</a>
                @if ($u->id !== auth()->id())<form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form>@endif</div></td>
        </tr>
    @endforeach
    </tbody></table></div>
<p class="mt-3 text-[13px] text-slate-500"><b>Administrator</b>: akses penuh. <b>Panitia</b>: hanya pendaftar, daftar ulang, dan siaran WhatsApp.</p>
@endsection
