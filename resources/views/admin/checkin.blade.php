@extends('layouts.admin')
@section('page', 'Daftar Ulang')
@section('content')
@php use App\Support\Phone; @endphp
<div class="mx-auto max-w-3xl space-y-5">
    <form method="GET" class="card">
        <label class="label" for="kode">Pindai QR bukti pendaftaran atau ketik nomor pendaftaran</label>
        <div class="flex gap-2">
            <input id="kode" name="kode" value="{{ $searched }}" class="field" placeholder="mis. 2027-0001 / 0812xxxx / hasil scan QR" autofocus autocomplete="off">
            <button class="btn btn-primary shrink-0">Cari</button>
        </div>
        <p class="mt-2 text-xs text-slate-500">Cara tercepat: arahkan kamera HP ke QR di kertas bukti (halaman ini terbuka otomatis bila Anda sudah login), atau gunakan alat pemindai barcode/QR USB — cukup klik kolom di atas lalu pindai.</p>
    </form>

    @if ($searched !== '' && ! $a)
        <div class="card border-red-200 bg-red-50 text-sm text-red-700">Pendaftar tidak ditemukan untuk “{{ $searched }}”. Periksa kembali nomornya.</div>
    @endif

    @if ($a)
        <div class="card">
            <div class="flex flex-wrap items-start gap-4">
                @if ($a->photo_path)<img src="{{ route('admin.applicants.file', [$a, 'foto']) }}" alt="Foto" class="h-32 w-24 rounded-lg border object-cover">@endif
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-slate-500">{{ $a->registration_no }} · {{ $a->academicYear->name }}</p>
                    <h2 class="text-xl font-extrabold">{{ $a->name }}</h2>
                    <p class="text-sm text-slate-600">{{ $a->major?->name ?? 'Jurusan belum dipilih' }} · {{ $a->wave?->name ?? 'Belum ada gelombang' }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span @class(['badge', 'bg-slate-100 text-slate-600' => $a->isDraft(), 'bg-amber-100 text-amber-800' => $a->status === 'submitted', 'bg-emerald-100 text-emerald-800' => $a->isVerified()])>{{ $a->statusLabel() }}</span>
                        @if ($a->selection)<span class="badge bg-brand-100 text-brand-800">{{ $a->selectionLabel() }}</span>@endif
                    </div>
                    @if ($a->wave)
                        <p class="mt-3 text-sm">Total biaya: <b>Rp {{ number_format($a->feeAfterDiscount(), 0, ',', '.') }}</b>
                            @if ($a->discount_amount)<span class="text-xs text-slate-500">(setelah potongan Rp {{ number_format($a->discount_amount, 0, ',', '.') }})</span>@endif</p>
                    @endif
                    <p class="mt-1 text-sm text-slate-500">WA: {{ Phone::local($a->phone) }} · Ortu: {{ $a->parent_name }}@if ($a->parent_phone) ({{ Phone::local($a->parent_phone) }})@endif</p>
                </div>
            </div>

            @if ($a->isDraft())
                <div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Pendaftar belum melengkapi formulir sehingga belum bisa daftar ulang.</div>
            @elseif ($a->reenrolled_at)
                <div class="mt-4 flex items-center gap-2 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800"><x-icon name="check-circle" class="h-5 w-5" /> Sudah daftar ulang pada {{ $a->reenrolled_at->translatedFormat('j F Y H:i') }}.</div>
            @else
                <form method="POST" action="{{ route('admin.applicants.reenroll', $a) }}" class="mt-4">@csrf
                    <button class="btn btn-primary w-full py-3 text-base"><x-icon name="check" class="h-5 w-5" /> Tandai sudah daftar ulang</button>
                </form>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('admin.applicants.show', $a) }}" class="btn btn-light">Buka detail & checklist berkas</a>
                @if ($a->reenrolled_at)<a href="{{ route('admin.checkin') }}" class="btn btn-light">Pindai berikutnya</a>@endif
            </div>
        </div>
    @endif

    <div class="card">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Daftar ulang terbaru</h2><span class="text-sm text-slate-500">{{ $count }} dari {{ $eligible }} pendaftar</span></div>
        @forelse ($recent as $r)
            <div class="flex justify-between border-t border-slate-100 py-2 text-sm"><a href="{{ route('admin.applicants.show', $r) }}" class="font-medium text-brand-700 hover:underline">{{ $r->name }}</a><span class="text-slate-500">{{ $r->major?->code }} · {{ $r->reenrolled_at->format('d/m H:i') }}</span></div>
        @empty <p class="text-sm text-slate-400">Belum ada yang daftar ulang.</p> @endforelse
    </div>
</div>
@endsection
