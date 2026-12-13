@extends('layouts.admin')
@section('page', 'Pilihan Pendaftaran')
@section('actions')<a href="{{ route('admin.options.create', $year) }}" class="btn btn-primary">+ Tambah pilihan</a>@endsection
@section('content')
@include('admin.years._tabs', ['active' => 'options'])
@error('year')<div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
<p class="mb-3 text-[13px] text-slate-500">Yang dipilih calon siswa di formulir (mis. FIKS, CADANGAN). Setiap pilihan menentukan masuk ke gelombang mana, potongan, voucher, dan masa berlakunya. Pilihan ikut tersalin saat membuat tahun ajaran baru.</p>
<details class="mb-4 rounded-lg border border-blue-100 bg-blue-50 px-3.5 py-2.5 text-[13px] text-slate-700"><summary class="cursor-pointer font-semibold">Contoh pengaturan</summary><ul class="mt-1 list-disc space-y-1 pl-5"><li>FIKS masuk Gelombang Khusus / gelombang sebelumnya, CADANGAN masuk gelombang saat mendaftar: FIKS = <i>Selalu gelombang pertama</i> atau <i>Gelombang sebelum yang berjalan</i>, CADANGAN = <i>Gelombang saat mendaftar</i>.</li><li>FIKS dapat potongan, CADANGAN tidak: keduanya <i>Gelombang saat mendaftar</i>, potongan hanya diisi pada FIKS.</li><li>Voucher berbatas waktu: isi kode voucher dan <i>Berlaku sampai</i>.</li></ul></details>
<div class="card overflow-x-auto !p-0">
    <table class="w-full">
        <thead><tr><th class="th">Pilihan</th><th class="th hidden md:table-cell">Masuk ke</th><th class="th hidden md:table-cell">Potongan</th><th class="th hidden xl:table-cell">Voucher</th><th class="th hidden xl:table-cell">Masa berlaku</th><th class="th hidden xl:table-cell text-right">Pendaftar</th><th class="th hidden sm:table-cell">Status</th><th class="th"></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($year->options as $o)
            <tr>
                <td class="td"><a href="{{ route('admin.options.edit', $o) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $o->label }}</a>
                    <p class="sub max-w-[13rem] truncate sm:max-w-xs">{{ $o->description }}</p>
                    <p class="sub md:hidden">→ {{ $o->ruleShort() }}@unless ($o->is_active) · <b>disembunyikan</b>@endunless</p><p class="sub xl:hidden">@if ($o->voucher_code)Voucher {{ $o->voucher_code }}@if ($o->closes_on) · s.d. {{ $o->closes_on->translatedFormat('j M Y') }}@endif @else Tanpa voucher @endif · {{ $counts[$o->id] ?? 0 }} pendaftar</p></td>
                <td class="td hidden min-w-[10rem] md:table-cell">{{ $o->ruleShort() }}</td>
                <td class="td hidden whitespace-nowrap md:table-cell">{{ $o->discountLabel() ?? '—' }}</td>
                <td class="td hidden xl:table-cell">@if ($o->voucher_code)<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $o->voucher_code }}</code>@else — @endif</td>
                <td class="td hidden whitespace-nowrap xl:table-cell">@if ($o->opens_on || $o->closes_on){{ $o->opens_on?->translatedFormat('j M Y') ?? '…' }} – {{ $o->closes_on?->translatedFormat('j M Y') ?? '…' }}@else Sepanjang tahun @endif</td>
                <td class="td hidden text-right tabular-nums xl:table-cell">{{ $counts[$o->id] ?? 0 }}</td>
                <td class="td hidden sm:table-cell"><span @class(['badge', 'bg-emerald-100 text-emerald-800' => $o->is_active, 'bg-slate-100 text-slate-600' => ! $o->is_active])>{{ $o->is_active ? 'Tampil' : 'Sembunyi' }}</span></td>
                <td class="td"><div class="row-actions"><a href="{{ route('admin.options.edit', $o) }}" class="act">Ubah</a>
                    <form method="POST" action="{{ route('admin.options.destroy', $o) }}" onsubmit="return confirm('Hapus pilihan ini?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form></div></td>
            </tr>
        @empty
            <tr><td colspan="8" class="td py-8 text-center text-slate-400">Belum ada pilihan pendaftaran.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
