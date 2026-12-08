@extends('layouts.admin')
@section('page', 'Pendaftar')
@section('content')
@php $f = request()->query(); @endphp
<form class="card mb-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
    <select name="tahun" class="field">@foreach ($years as $y)<option value="{{ $y->id }}" @selected($year && $y->id === $year->id)>{{ $y->name }}</option>@endforeach</select>
    <input name="q" value="{{ $f['q'] ?? '' }}" class="field lg:col-span-2" placeholder="Cari nama / WA / no. daftar / sekolah">
    <select name="status" class="field"><option value="">Semua status</option>@foreach (['draft' => 'Belum isi formulir', 'submitted' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi'] as $k => $t)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $t }}</option>@endforeach</select>
    <select name="jurusan" class="field"><option value="">Semua jurusan</option>@foreach ($majors as $m)<option value="{{ $m->id }}" @selected(($f['jurusan'] ?? '') == $m->id)>{{ $m->code }}</option>@endforeach</select>
    <select name="gelombang" class="field"><option value="">Semua gelombang</option>@foreach ($waves as $w)<option value="{{ $w->id }}" @selected(($f['gelombang'] ?? '') == $w->id)>{{ $w->name }}</option>@endforeach</select>
    <div class="flex gap-2 sm:col-span-3 lg:col-span-6">
        <button class="btn btn-primary">Terapkan</button>
        <a href="{{ route('admin.applicants.index') }}" class="btn btn-light">Reset</a>
        <a href="{{ route('admin.applicants.export', $f) }}" class="btn btn-light ml-auto"><x-icon name="download" class="h-4 w-4" /> Ekspor CSV</a>
    </div>
</form>
<div class="card overflow-x-auto !p-0">
    <table class="w-full xl:min-w-[800px]">
        <thead class="bg-slate-50"><tr><th class="th hidden xl:table-cell">No. Daftar</th><th class="th">Nama</th><th class="th hidden xl:table-cell">WhatsApp</th><th class="th hidden xl:table-cell">Jurusan</th><th class="th hidden xl:table-cell">Seleksi</th><th class="th hidden xl:table-cell">Gelombang</th><th class="th hidden xl:table-cell">Status</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($applicants as $a)
            <tr>
                <td class="td font-mono text-xs hidden xl:table-cell">{{ $a->registration_no }}</td>
                <td class="td w-full font-medium xl:w-auto">{{ $a->name }}<div class="text-xs font-normal text-slate-400">{{ $a->school_origin }}</div><div class="mt-0.5 text-xs font-normal text-slate-500 xl:hidden">{{ $a->registration_no }} · {{ \App\Support\Phone::local($a->phone) }}@if ($a->major) · {{ $a->major->code }}@endif</div><div class="mt-1 xl:hidden"><span @class(['badge', 'bg-slate-100 text-slate-600' => $a->status === 'draft', 'bg-amber-100 text-amber-800' => $a->status === 'submitted', 'bg-emerald-100 text-emerald-800' => $a->status === 'verified'])>{{ $a->statusLabel() }}</span></div></td>
                <td class="td hidden xl:table-cell">{{ \App\Support\Phone::local($a->phone) }}</td>
                <td class="td hidden xl:table-cell">{{ $a->major?->code ?? '—' }}</td>
                <td class="td hidden xl:table-cell">{{ $a->selectionLabel() }}</td>
                <td class="td hidden xl:table-cell">{{ $a->wave?->name ?? '—' }}</td>
                <td class="td hidden xl:table-cell"><span @class(['badge', 'bg-slate-100 text-slate-600' => $a->status === 'draft', 'bg-amber-100 text-amber-800' => $a->status === 'submitted', 'bg-emerald-100 text-emerald-800' => $a->status === 'verified'])>{{ $a->statusLabel() }}</span></td>
                <td class="td text-right"><a href="{{ route('admin.applicants.show', $a) }}" class="btn btn-light !py-1.5">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="td py-8 text-center text-slate-400">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $applicants->links() }}</div>
@endsection
