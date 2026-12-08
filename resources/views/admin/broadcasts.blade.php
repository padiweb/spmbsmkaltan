@extends('layouts.admin')
@section('page', 'Siaran WhatsApp')
@section('content')
@unless ($waReady)<div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">WhatsApp belum aktif: isi <code>FONNTE_TOKEN</code> di .env dan aktifkan di Pengaturan Situs. Siaran tetap bisa dibuat tetapi belum terkirim.</div>@endunless
<div class="grid gap-5 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.broadcasts.store') }}" class="card space-y-3">
        @csrf
        <h2 class="font-bold">Siaran baru {{ $year ? '— '.$year->name : '' }}</h2>
        <div><label class="label">Judul (internal)</label><input name="title" value="{{ old('title') }}" class="field" required></div>
        <div><label class="label">Penerima</label><select name="target" class="field">@foreach ($targets as $k => $t)<option value="{{ $k }}" @selected(old('target') === $k)>{{ $t }}</option>@endforeach</select>@error('target')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">Pesan</label><textarea name="message" rows="6" class="field" required>{{ old('message') }}</textarea><p class="mt-1 text-xs text-slate-500">Variabel: {nama} {no_daftar}</p></div>
        <button class="btn btn-primary w-full" onclick="return confirm('Jadwalkan siaran ke semua penerima terpilih?')">Jadwalkan siaran</button>
        <p class="text-xs text-slate-500">Dikirim bertahap (±3 pesan/menit, pukul 07.00–21.00) agar nomor pengirim aman.</p>
    </form>
    <div class="space-y-3 lg:col-span-2">
        @forelse ($broadcasts as $b)
            <div class="card">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="font-bold">{{ $b->title }}</p><p class="text-xs text-slate-500">{{ $b->created_at->translatedFormat('j M Y H:i') }}</p></div>
                    <span @class(['badge', 'bg-sky-100 text-sky-800' => $b->status === 'running', 'bg-amber-100 text-amber-800' => $b->status === 'paused', 'bg-emerald-100 text-emerald-800' => $b->status === 'done'])>{{ ['running' => 'Berjalan', 'paused' => 'Dijeda', 'done' => 'Selesai'][$b->status] }}</span>
                </div>
                @php $pct = $b->total ? round(($b->sent + $b->failed) / $b->total * 100) : 0; @endphp
                <div class="mt-3 h-2 rounded bg-slate-100"><div class="h-2 rounded bg-brand-600" style="width: {{ $pct }}%"></div></div>
                <p class="mt-2 text-sm text-slate-600">Terkirim <b>{{ $b->sent }}</b> · Gagal <b>{{ $b->failed }}</b> · Antre <b>{{ $b->pending }}</b> dari {{ $b->total }}</p>
                <div class="mt-3 flex gap-2">
                    @if ($b->status !== 'done')<form method="POST" action="{{ route('admin.broadcasts.toggle', $b) }}">@csrf<button class="btn btn-light !py-1.5"><x-icon :name="$b->status === 'running' ? 'pause' : 'play'" class="h-4 w-4" /> {{ $b->status === 'running' ? 'Jeda' : 'Lanjutkan' }}</button></form>@endif
                    <form method="POST" action="{{ route('admin.broadcasts.destroy', $b) }}" onsubmit="return confirm('Hapus siaran dan sisa antreannya?')">@csrf @method('DELETE')<button class="btn btn-light !py-1.5 text-red-600">Hapus</button></form>
                </div>
            </div>
        @empty
            <div class="card text-slate-400">Belum ada siaran.</div>
        @endforelse
    </div>
</div>
@endsection
