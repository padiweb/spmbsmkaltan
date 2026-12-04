@extends('layouts.admin')
@section('page', 'Tahun Ajaran')
@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="card overflow-x-auto !p-0 lg:col-span-2">
        <table class="w-full">
            <thead class="bg-slate-50"><tr><th class="th">Tahun ajaran</th><th class="th">Gelombang</th><th class="th">Pendaftar</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($years as $y)
                <tr>
                    <td class="td font-bold">{{ $y->name }}</td><td class="td">{{ $y->waves_count }}</td><td class="td">{{ $y->applicants_count }}</td>
                    <td class="td">@if ($y->is_active)<span class="badge bg-emerald-100 text-emerald-800">Aktif</span>@endif <span class="badge {{ $y->registration_open ? 'bg-sky-100 text-sky-800' : 'bg-red-100 text-red-700' }}">{{ $y->registration_open ? 'Dibuka' : 'Ditutup' }}</span></td>
                    <td class="td text-right"><a href="{{ route('admin.years.show', $y) }}" class="btn btn-light !py-1.5">Kelola</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <form method="POST" action="{{ route('admin.years.store') }}" class="card space-y-3">
        @csrf
        <h2 class="font-bold">Buat tahun ajaran baru</h2>
        <p class="text-xs text-slate-500">Cukup ini setiap tahun: salin jadwal & biaya dari tahun lalu, tanggal otomatis bergeser. Lalu sesuaikan seperlunya.</p>
        <div><label class="label">Nama</label><input name="name" value="{{ old('name', $suggest) }}" class="field" placeholder="2027/2028" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">Salin gelombang dari</label><select name="copy_from" class="field"><option value="">— Mulai kosong —</option>@foreach ($years as $y)<option value="{{ $y->id }}" @selected($loop->first)>{{ $y->name }}</option>@endforeach</select></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="activate" value="1" checked> Jadikan tahun ajaran aktif (tampil di beranda)</label>
        <button class="btn btn-primary w-full">Buat</button>
    </form>
</div>
@endsection
