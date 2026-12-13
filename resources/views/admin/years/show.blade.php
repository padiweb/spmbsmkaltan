@extends('layouts.admin')
@section('page', 'Gelombang')
@section('actions')<a href="{{ route('admin.waves.create', $year) }}" class="btn btn-primary">+ Tambah gelombang</a>@endsection
@section('content')
@include('admin.years._tabs', ['active' => 'waves'])
@php $st = $year->registrationStatus(); @endphp
<form method="POST" action="{{ route('admin.years.update', $year) }}" class="card mb-4">
    @csrf @method('PUT')
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <h2>Periode buka & tutup pendaftaran</h2>
        <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $st === 'open', 'bg-amber-100 text-amber-800' => $st === 'scheduled', 'bg-slate-200 text-slate-700' => $st === 'ended', 'bg-red-100 text-red-700' => $st === 'closed'])>{{ ['open' => 'Sedang dibuka', 'scheduled' => 'Terjadwal', 'ended' => 'Sudah berakhir', 'closed' => 'Ditutup manual'][$st] }}</span>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Dibuka mulai <span class="text-xs text-slate-400">(opsional)</span></label><input type="date" name="opens_on" value="{{ old('opens_on', $year->opens_on?->toDateString()) }}" class="field"></div>
        <div><label class="label">Ditutup setelah <span class="text-xs text-slate-400">(opsional)</span></label><input type="date" name="closes_on" value="{{ old('closes_on', $year->closes_on?->toDateString()) }}" class="field">@error('closes_on')<p class="err">{{ $message }}</p>@enderror</div>
        <label class="flex items-center gap-2 self-end pb-2.5 text-sm"><input type="checkbox" name="registration_open" value="1" @checked($year->registration_open)> Saklar pendaftaran aktif</label>
    </div>
    <p class="mt-2 text-xs text-slate-500">Pendaftaran menerima pendaftar baru bila saklar aktif <b>dan</b> hari ini berada di antara tanggal buka–tutup (jika diisi). Matikan saklar untuk menutup seketika, kapan pun.</p>
    <button class="btn btn-primary mt-3">Simpan periode</button>
</form>
@if ($notices)
    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-[13px] text-amber-900">
        <p class="mb-1 flex items-center gap-2 font-bold"><x-icon name="info" class="h-4 w-4" /> Periksa jadwal gelombang</p>
        <ul class="list-disc space-y-1 pl-5">@foreach ($notices as $n)<li>{{ $n }}</li>@endforeach</ul>
    </div>
@endif
@error('year')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror

<div class="mb-2 flex items-end justify-between gap-3">
    <h2>Daftar gelombang <span class="font-normal text-slate-400">· {{ $year->waves->count() }}</span></h2>
    <p class="hidden text-xs text-slate-500 sm:block">Gelombang berjalan ditentukan otomatis dari tanggal hari ini. Aturan FIKS/CADANGAN ada di <a href="{{ route('admin.years.options', $year) }}" class="font-semibold text-brand-700 hover:underline">Pilihan pendaftaran</a>.</p>
</div>
<div class="card overflow-x-auto !p-0">
    <table class="w-full">
        <thead><tr><th class="th">Gelombang</th><th class="th hidden md:table-cell">Periode</th><th class="th hidden sm:table-cell">Status</th><th class="th hidden sm:table-cell text-right">Total biaya</th><th class="th hidden lg:table-cell text-right">Pendaftar</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($year->waves as $w)
            @php [$stLabel, $stTone] = ['open' => ['Berjalan', 'bg-emerald-100 text-emerald-800'], 'upcoming' => ['Akan datang', 'bg-sky-100 text-sky-800'], 'closed' => ['Selesai', 'bg-slate-100 text-slate-600']][$w->stateOn()]; @endphp
            <tr>
                <td class="td"><a href="{{ route('admin.waves.edit', $w) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $w->name }}</a>@if ($w->badge)<span class="badge ml-1.5 hidden bg-amber-100 text-amber-800 sm:inline-flex">{{ $w->badge }}</span>@endif
                    <p class="sub md:hidden">{{ $w->periodLabel() }}</p><p class="mt-1 sm:hidden"><span class="badge {{ $stTone }}">{{ $stLabel }}</span> <span class="sub">· {{ $w->totalFee() ? 'Rp '.number_format($w->totalFee(), 0, ',', '.') : 'Gratis' }}</span></p></td>
                <td class="td hidden whitespace-nowrap md:table-cell">{{ $w->periodLabel() }}</td>
                <td class="td hidden sm:table-cell"><span class="badge {{ $stTone }}">{{ $stLabel }}</span></td>
                <td class="td hidden whitespace-nowrap text-right tabular-nums sm:table-cell">{{ $w->totalFee() ? 'Rp '.number_format($w->totalFee(), 0, ',', '.') : 'Gratis' }}</td>
                <td class="td hidden text-right tabular-nums lg:table-cell">{{ $counts[$w->id] ?? 0 }}</td>
                <td class="td"><div class="row-actions"><a href="{{ route('admin.waves.edit', $w) }}" class="act">Ubah</a>
                    <form method="POST" action="{{ route('admin.waves.destroy', $w) }}" onsubmit="return confirm('Hapus gelombang ini?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form></div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="td py-8 text-center text-slate-400">Belum ada gelombang. Tambahkan gelombang pertama.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
