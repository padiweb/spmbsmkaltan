@php
    use App\Models\Setting;
    use App\Support\Phone;
    use App\Support\Qr;
    $school = Setting::get('school_name');
    $verified = $a->isVerified();
    $wave = $a->wave;
    $docNo = 'SPMB/'.$a->academicYear->name.'/'.$a->registration_no;
@endphp
@extends('layouts.app')
@section('title', 'Bukti Pendaftaran '.$a->registration_no)
@section('body')
<style>
    @page { size: A4; margin: 12mm; }
    @media print {
        html, body { background: #fff !important; }
        .sheet { box-shadow: none !important; margin: 0 !important; max-width: none !important; padding: 0 !important; border: 0 !important; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
    .doc { font-family: 'Inter', Arial, sans-serif; color: #0f172a; }
    .doc td, .doc th { vertical-align: top; }
</style>

<div class="no-print mx-auto mt-4 flex max-w-[210mm] items-center justify-between px-4">
    <p class="text-sm text-slate-500">Pratinjau cetak — ukuran kertas A4</p>
    <button onclick="window.print()" class="btn btn-primary"><x-icon name="printer" class="h-4 w-4" /> Cetak / Simpan PDF</button>
</div>

<article class="sheet doc relative mx-auto my-4 max-w-[210mm] overflow-hidden bg-white p-[14mm] text-[13px] leading-relaxed shadow-lg ring-1 ring-slate-200">
    {{-- watermark status --}}
    <div class="pointer-events-none absolute inset-0 grid place-items-center" aria-hidden="true">
        <span class="-rotate-30 select-none text-[88px] font-black tracking-widest {{ $verified ? 'text-emerald-600/[.06]' : 'text-amber-500/[.09]' }}">{{ $verified ? 'TERVERIFIKASI' : 'SEMENTARA' }}</span>
    </div>

    {{-- KOP SURAT --}}
    <header class="relative flex items-center gap-4 text-center">
        <img src="{{ asset('img/logosmk.png') }}" alt="" class="h-[22mm] w-[22mm] shrink-0 object-contain">
        <div class="flex-1">
            <p class="text-[11px] font-semibold uppercase tracking-[.18em] text-slate-600">Panitia Seleksi Penerimaan Murid Baru (SPMB)</p>
            <h1 class="text-[22px] font-extrabold uppercase leading-tight tracking-wide">{{ $school }}</h1>
            <p class="text-[11.5px] text-slate-600">{{ Setting::get('school_address') }}</p>
            <p class="text-[11.5px] text-slate-600">Telp/WA: {{ Setting::get('contact_phone') }}</p>
        </div>
        <div class="w-[22mm] shrink-0"></div>
    </header>
    <div class="relative mt-2 border-t-[3px] border-slate-900"></div>
    <div class="relative mt-[2px] border-t border-slate-900"></div>

    {{-- JUDUL --}}
    <div class="relative mt-5 text-center">
        <h2 class="text-[15px] font-extrabold uppercase tracking-wide underline underline-offset-4">Bukti Pendaftaran Calon Peserta Didik Baru</h2>
        <p class="mt-1 text-[12px]">Tahun Pelajaran {{ $a->academicYear->name }}</p>
        <p class="text-[12px]">Nomor: <span class="font-semibold">{{ $docNo }}</span></p>
    </div>

    {{-- IDENTITAS + FOTO + QR --}}
    <section class="relative mt-5 flex gap-5">
        <div class="flex-1">
            <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">A. Data Calon Peserta Didik</p>
            <table class="w-full">
                @foreach ([
                    'No. Pendaftaran' => '<b class="text-[14px] tracking-wide">'.e($a->registration_no).'</b>',
                    'Nama lengkap' => '<b>'.e($a->name).'</b>',
                    'Tanggal lahir' => e($a->birth_date?->translatedFormat('j F Y')),
                    'Jenis kelamin' => e($a->gender),
                    'Asal sekolah' => e($a->school_origin),
                    'Alamat' => e($a->address),
                    'Nomor WhatsApp' => e(Phone::local($a->phone)),
                    'Jurusan pilihan' => e($a->major?->name).($a->major ? ' ('.e($a->major->code).')' : ''),
                ] as $k => $v)
                    <tr><td class="w-[38mm] py-[2px] pr-2 text-slate-600">{{ $k }}</td><td class="py-[2px]">: {!! $v !!}</td></tr>
                @endforeach
            </table>
            <p class="mb-1 mt-3 text-[11px] font-bold uppercase tracking-wider text-slate-500">B. Data Orang Tua / Wali</p>
            <table class="w-full">
                @foreach (['Nama' => $a->parent_name, 'Pekerjaan' => $a->parent_job ?: '-', 'Nomor WhatsApp' => Phone::local($a->parent_phone) ?: '-'] as $k => $v)
                    <tr><td class="w-[38mm] py-[2px] pr-2 text-slate-600">{{ $k }}</td><td class="py-[2px]">: {{ $v }}</td></tr>
                @endforeach
            </table>
        </div>
        <aside class="flex w-[40mm] shrink-0 flex-col items-center gap-3">
            <div class="grid h-[40mm] w-[30mm] place-items-center overflow-hidden border border-slate-400 bg-slate-50 text-center text-[10px] text-slate-400">
                @if ($a->photo_path)
                    <img src="{{ auth('applicant')->check() ? route('portal.file', 'foto') : route('admin.applicants.file', [$a, 'foto']) }}" alt="Pas foto" class="h-full w-full object-cover">
                @else Pas foto 3x4 @endif
            </div>
            <div class="text-center">
                <div class="mx-auto h-[32mm] w-[32mm] border border-slate-300 p-[1.5mm]">{!! Qr::svg($a->verifyUrl()) !!}</div>
                <p class="mt-1 text-[9.5px] leading-tight text-slate-500">Pindai untuk verifikasi<br>keaslian & daftar ulang</p>
            </div>
        </aside>
    </section>

    {{-- STATUS & BIAYA --}}
    <section class="relative mt-4">
        <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">C. Status Pendaftaran & Biaya</p>
        <div class="grid grid-cols-3 gap-0 border border-slate-400 text-center">
            <div class="border-r border-slate-300 p-2"><p class="text-[10.5px] text-slate-500">Pilihan pendaftaran</p><p class="font-bold">{{ $a->selectionLabel() }}</p></div>
            <div class="border-r border-slate-300 p-2"><p class="text-[10.5px] text-slate-500">Gelombang</p><p class="font-bold">{{ $wave?->name ?? 'Ditetapkan panitia' }}</p></div>
            <div class="p-2"><p class="text-[10.5px] text-slate-500">Status</p><p class="font-bold {{ $verified ? 'text-emerald-700' : 'text-amber-600' }}">{{ $verified ? 'TERVERIFIKASI' : 'MENUNGGU VERIFIKASI' }}</p></div>
        </div>

        @if ($wave)
            <table class="mt-2 w-full border border-slate-400 text-[12px]">
                <thead class="bg-slate-100"><tr><th class="border-b border-slate-300 px-2 py-1 text-left">Rincian biaya — {{ $wave->name }}</th><th class="w-[38mm] border-b border-slate-300 px-2 py-1 text-right">Jumlah</th></tr></thead>
                <tbody>
                    @foreach ($wave->fees ?? [] as $f)
                        <tr><td class="border-b border-slate-200 px-2 py-[2px]">{{ $f['label'] }}</td><td class="border-b border-slate-200 px-2 py-[2px] text-right">{{ is_null($f['amount']) ? 'GRATIS' : 'Rp '.number_format($f['amount'], 0, ',', '.') }}</td></tr>
                    @endforeach
                    @if ($a->discount_amount)
                        <tr><td class="border-b border-slate-200 px-2 py-[2px] text-emerald-700">Potongan{{ $a->discount_note ? ' — '.$a->discount_note : '' }}{{ $a->scholarship ? ' ('.$a->scholarship->title.')' : '' }}</td><td class="border-b border-slate-200 px-2 py-[2px] text-right text-emerald-700">− Rp {{ number_format($a->discount_amount, 0, ',', '.') }}</td></tr>
                    @elseif ($a->scholarship)
                        <tr><td colspan="2" class="border-b border-slate-200 px-2 py-[2px] text-emerald-700">Beasiswa: {{ $a->scholarship->title }}</td></tr>
                    @endif
                    <tr class="bg-slate-100 font-bold"><td class="px-2 py-1">JUMLAH YANG HARUS DIBAYAR</td><td class="px-2 py-1 text-right">Rp {{ number_format($a->feeAfterDiscount(), 0, ',', '.') }}</td></tr>
                </tbody>
            </table>
            <p class="mt-1 text-[10.5px] italic text-slate-500">{{ Setting::get('payment_note') }}</p>
        @endif
    </section>

    {{-- CATATAN --}}
    <section class="relative mt-4">
        <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">D. Catatan</p>
        <ol class="list-decimal space-y-[2px] pl-5 text-[12px]">
            @foreach (Setting::lines('proof_notes') as $n)<li>{{ $n }}</li>@endforeach
        </ol>
    </section>

    {{-- TANDA TANGAN --}}
    <section class="relative mt-6 grid grid-cols-2 text-center text-[12px]">
        <div>
            <p>&nbsp;</p><p>Calon Peserta Didik / Orang Tua,</p>
            <div class="h-[20mm]"></div>
            <p class="font-semibold underline underline-offset-2">{{ $a->name }}</p>
        </div>
        <div>
            <p>{{ Setting::get('school_city') }}, {{ ($a->submitted_at ?? now())->translatedFormat('j F Y') }}</p>
            <p>Panitia SPMB {{ $school }},</p>
            <div class="relative h-[20mm]">
                @if ($verified)
                    <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-6 rounded border-[3px] border-emerald-600 px-3 py-1 text-[13px] font-black uppercase tracking-wider text-emerald-700/80">Terverifikasi</span>
                @endif
            </div>
            <p class="font-semibold underline underline-offset-2">{{ Setting::get('committee_head') ?: ($a->verifier?->name ?: '(............................)') }}</p>
            <p class="text-[10.5px] text-slate-500">{{ Setting::get('committee_head') ? 'Ketua Panitia SPMB' : ($verified ? 'Diverifikasi '.$a->verified_at?->translatedFormat('j F Y') : '') }}</p>
        </div>
    </section>

    <footer class="relative mt-5 flex items-center justify-between border-t border-slate-300 pt-2 text-[9.5px] text-slate-500">
        <span>Dokumen dibuat otomatis oleh sistem SPMB · Dicetak {{ now()->translatedFormat('j F Y H:i') }}</span>
        <span>{{ $docNo }}</span>
    </footer>
</article>
@endsection
