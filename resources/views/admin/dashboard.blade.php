@extends('layouts.admin')
@section('page', 'Dashboard')
@section('content')
@if (! $year)
    <div class="card">Belum ada tahun ajaran. Jalankan <code>php artisan spmb:install</code> atau buat di menu Tahun Ajaran.</div>
@else
<form class="mb-5 flex items-center gap-2 text-sm">
    <label class="text-slate-500">Tahun ajaran</label>
    <select name="tahun" class="field !w-auto" onchange="this.form.submit()">@foreach ($years as $y)<option value="{{ $y->id }}" @selected($y->id === $year->id)>{{ $y->name }}{{ $y->is_active ? ' (aktif)' : '' }}</option>@endforeach</select>
    @php $st = $year->registrationStatus(); @endphp
    <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $st === 'open', 'bg-amber-100 text-amber-800' => $st === 'scheduled', 'bg-red-100 text-red-700' => in_array($st, ['closed', 'ended'])])>{{ ['open' => 'Pendaftaran dibuka', 'scheduled' => 'Pendaftaran dijadwalkan', 'ended' => 'Pendaftaran berakhir', 'closed' => 'Pendaftaran ditutup'][$st] }}</span>
</form>
@if ($hint)<div class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><x-icon name="info" class="mt-0.5 h-5 w-5 shrink-0" /><div>{{ $hint }} <a href="{{ route('admin.years.index') }}" class="font-semibold underline">Buka menu</a></div></div>@endif
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([['Total akun', $total, 'text-slate-800'], ['Belum isi formulir', $draft, 'text-slate-500'], ['Menunggu verifikasi', $submitted, 'text-amber-600'], ['Terverifikasi', $verified, 'text-emerald-600']] as [$t, $n, $c])
        <div class="card"><p class="text-sm text-slate-500">{{ $t }}</p><p class="mt-1 text-3xl font-extrabold {{ $c }}">{{ $n }}</p></div>
    @endforeach
</div>
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    @foreach ([['Per jurusan (sudah isi formulir)', $byMajor], ['Per gelombang', $byWave]] as [$title, $rows])
        <div class="card">
            <h2 class="mb-3 font-bold">{{ $title }}</h2>
            @php $max = max($rows->max('total'), 1); @endphp
            @forelse ($rows as $r)
                <div class="mb-3"><div class="flex justify-between text-sm"><span>{{ $r->label }}</span><b>{{ $r->total }}</b></div>
                <div class="mt-1 h-2 rounded bg-slate-100"><div class="h-2 rounded bg-brand-600" style="width: {{ round($r->total / $max * 100) }}%"></div></div></div>
            @empty <p class="text-sm text-slate-400">Belum ada data.</p> @endforelse
        </div>
    @endforeach
    <div class="card">
        <h2 class="mb-3 font-bold">Pilihan pendaftaran</h2>
        @foreach ($bySelection as $r)<p class="flex justify-between text-sm"><span>{{ $r->label }}</span><b>{{ $r->total }}</b></p>@endforeach
        <p class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm"><span>Sudah daftar ulang</span><b>{{ $reenrolled }}</b></p>
    </div>
</div>
<div class="card mt-5">
    <h2 class="mb-3 font-bold">Pendaftar terbaru</h2>
    <div class="overflow-x-auto"><table class="w-full">
        @forelse ($latest as $a)
            <tr class="border-t border-slate-100"><td class="td"><a class="font-medium text-brand-700 hover:underline" href="{{ route('admin.applicants.show', $a) }}">{{ $a->name }}</a></td><td class="td">{{ $a->major?->code }}</td><td class="td">{{ $a->statusLabel() }}</td><td class="td text-slate-400">{{ $a->created_at->diffForHumans() }}</td></tr>
        @empty <tr><td class="td text-slate-400">Belum ada pendaftar.</td></tr> @endforelse
    </table></div>
</div>
@endif
@endsection
