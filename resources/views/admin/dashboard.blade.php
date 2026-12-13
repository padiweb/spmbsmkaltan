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
<div class="stat">
    @foreach ([['Total akun', $total, 'text-slate-900', null], ['Belum isi formulir', $draft, 'text-slate-900', 'bg-slate-400'], ['Menunggu verifikasi', $submitted, 'text-amber-700', 'bg-amber-500'], ['Terverifikasi', $verified, 'text-emerald-700', 'bg-emerald-500']] as [$t, $n, $c, $dot])
        <div>
            <p class="flex items-center gap-2 text-[13px] text-slate-500">@if ($dot)<span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>@endif{{ $t }}</p>
            <p class="mt-1 text-[28px] font-bold leading-none tracking-tight tabular-nums {{ $c }}">{{ number_format($n, 0, ',', '.') }}</p>
        </div>
    @endforeach
</div>
<div class="mt-5 grid gap-5 lg:grid-cols-3">
    @foreach ([['Per jurusan (sudah isi formulir)', $byMajor], ['Per gelombang', $byWave]] as [$title, $rows])
        <div class="card">
            <h2 class="mb-4">{{ $title }}</h2>
            @php $max = max($rows->max('total'), 1); @endphp
            @forelse ($rows as $r)
                <div class="mb-3.5"><div class="flex justify-between gap-3 text-sm"><span class="text-slate-700">{{ $r->label }}</span><b class="tabular-nums">{{ $r->total }}</b></div>
                <div class="mt-1.5 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-brand-600" style="width: {{ round($r->total / $max * 100) }}%"></div></div></div>
            @empty <p class="text-sm text-slate-400">Belum ada data.</p> @endforelse
        </div>
    @endforeach
    <div class="card">
        <h2 class="mb-4">Pilihan pendaftaran</h2>
        @foreach ($bySelection as $r)<p class="flex justify-between py-1 text-sm"><span class="text-slate-700">{{ $r->label }}</span><b class="tabular-nums">{{ $r->total }}</b></p>@endforeach
        <p class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm"><span>Sudah daftar ulang</span><b>{{ $reenrolled }}</b></p>
    </div>
</div>
<div class="card mt-5 !p-0">
    <div class="flex items-center justify-between px-5 py-4"><h2>Pendaftar terbaru</h2><a href="{{ route('admin.applicants.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua</a></div>
    <div class="overflow-x-auto"><table class="w-full">
        <thead><tr><th class="th">Nama</th><th class="th hidden sm:table-cell">Jurusan</th><th class="th">Status</th><th class="th hidden text-right md:table-cell">Masuk</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($latest as $a)
            @php $tone = ['draft' => 'bg-slate-100 text-slate-600', 'submitted' => 'bg-amber-50 text-amber-800', 'verified' => 'bg-emerald-50 text-emerald-800'][$a->status] ?? 'bg-slate-100 text-slate-600'; @endphp
            <tr><td class="td"><a class="font-medium text-slate-900 hover:text-brand-700 hover:underline" href="{{ route('admin.applicants.show', $a) }}">{{ $a->name }}</a><p class="sub sm:hidden">{{ $a->major?->code ?? '—' }} · {{ $a->created_at->diffForHumans() }}</p></td><td class="td hidden sm:table-cell">{{ $a->major?->code ?? '—' }}</td><td class="td"><span class="badge {{ $tone }}">{{ $a->statusLabel() }}</span></td><td class="td hidden text-right text-slate-400 md:table-cell">{{ $a->created_at->diffForHumans() }}</td></tr>
        @empty <tr><td class="td text-slate-400" colspan="4">Belum ada pendaftar.</td></tr> @endforelse
        </tbody>
    </table></div>
</div>
@endif
@endsection
