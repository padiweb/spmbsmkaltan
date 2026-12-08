@php
    use App\Models\Setting;
    use App\Support\Phone;
    $school = Setting::get('school_name');
    $waNumber = Phone::normalize(Setting::get('contact_phone'));
    $waLink = $waNumber ? 'https://wa.me/'.$waNumber.'?text='.rawurlencode('Halo, saya ingin bertanya tentang pendaftaran '.$school) : '#';
    $open = $year && $year->acceptsRegistration();
@endphp
@extends('layouts.app')
@section('title', 'SPMB '.($year?->name ?? '').' — '.$school)

@section('body')
<header class="fixed inset-x-0 top-0 z-50 border-b border-slate-200/70 bg-white/90 backdrop-blur" x-data="{ menu: false }">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-3">
        <a href="#" class="flex items-center gap-3">
            <img src="{{ asset('img/logosmk.png') }}" alt="" class="h-10 w-10 object-contain">
            <span class="font-bold text-brand-800">{{ $school }}</span>
        </a>
        <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
            <a href="#biaya" class="hover:text-brand-700">Biaya</a>
            <a href="#beasiswa" class="hover:text-brand-700">Beasiswa</a>
            <a href="#syarat" class="hover:text-brand-700">Syarat & Alur</a>
            <a href="#jurusan" class="hover:text-brand-700">Jurusan</a>
            @if ($facilities->isNotEmpty())<a href="#fasilitas" class="hover:text-brand-700">Fasilitas</a>@endif
            <a href="#kontak" class="hover:text-brand-700">Kontak</a>
            @auth('applicant')
                <a href="{{ route('portal') }}" class="btn btn-primary">Portal Saya</a>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-slate-700 hover:text-brand-700">Masuk</a>
                @if ($open)<a href="{{ route('register') }}" class="btn btn-primary">Daftar Sekarang</a>@endif
            @endauth
        </nav>
        <button class="rounded-lg p-2 text-brand-700 md:hidden" @click="menu = !menu" aria-label="Menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
    <div x-show="menu" x-cloak @click="menu = false" class="border-t border-slate-100 bg-white px-5 py-3 text-sm md:hidden">
        @foreach (['#biaya' => 'Biaya', '#beasiswa' => 'Beasiswa', '#syarat' => 'Syarat & Alur', '#jurusan' => 'Jurusan', '#fasilitas' => 'Fasilitas', '#kontak' => 'Kontak'] as $h => $t)
            @continue($h === '#fasilitas' && $facilities->isEmpty())
            <a href="{{ $h }}" class="block py-2 text-slate-700">{{ $t }}</a>
        @endforeach
        @if ($open)<a href="{{ route('register') }}" class="btn btn-primary mt-2 w-full">Daftar Sekarang</a>@endif
        <a href="{{ route('login') }}" class="btn btn-light mt-2 w-full">Sudah punya akun? Masuk</a>
    </div>
</header>

{{-- HERO --}}
<section class="bg-gradient-to-br from-slate-50 to-brand-50 pt-28 pb-20">
    <div class="mx-auto grid max-w-6xl items-center gap-12 px-5 md:grid-cols-2">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-brand-100 bg-white px-4 py-1.5 text-xs font-semibold text-brand-700">
                <span class="h-2 w-2 animate-pulse rounded-full bg-brand-500"></span>
                PENERIMAAN PESERTA DIDIK BARU {{ $year?->name }}
            </span>
            <h1 class="mt-6 font-display text-4xl font-extrabold leading-tight text-slate-900 md:text-5xl">{{ Setting::get('hero_title') }}</h1>
            <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ Setting::get('hero_text') }}</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                @if ($open)
                    <a href="{{ route('register') }}" class="btn btn-primary px-6 py-3 text-base sm:w-auto">Daftar Sekarang</a>
                @else
                    <span class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900"><x-icon name="clock" class="h-5 w-5 shrink-0" /> {{ $year?->closedMessage() ?? 'Pendaftaran saat ini ditutup.' }}</span>
                @endif
                <a href="#beasiswa" class="btn btn-light px-6 py-3 text-base">Lihat Beasiswa</a>
            </div>
            @if ($currentWave)
                <p class="mt-5 text-sm text-slate-600">Sedang dibuka: <strong class="text-brand-700">{{ $currentWave->name }}</strong> ({{ $currentWave->periodLabel() }})</p>
            @endif
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach ([['globe', 'Program Unggulan', 'Kerja di Jepang'], ['academic-cap', 'Beasiswa', 'Tersedia lengkap'], ['shield-check', 'Sertifikasi', 'JLPT & keahlian'], ['briefcase', 'Magang Industri', 'Terjamin']] as [$ic, $a, $b])
                <div class="card flex items-center gap-3 !p-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700"><x-icon :name="$ic" class="h-6 w-6" /></span>
                    <div><p class="text-xs text-slate-500">{{ $a }}</p><p class="text-sm font-semibold">{{ $b }}</p></div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- BIAYA / GELOMBANG --}}
<section id="biaya" class="bg-white py-20">
    <div class="mx-auto max-w-6xl px-5" x-data="{ detail: false }">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold text-slate-900">Jadwal & Biaya Pendaftaran</h2>
            <p class="mt-2 text-slate-500">{{ Setting::get('closing_note') }}</p>
        </div>

        @if ($waves->isEmpty())
            <p class="text-center text-slate-500">Jadwal pendaftaran akan segera diumumkan.</p>
        @else
            <div class="grid gap-5 sm:grid-cols-2 {{ [1=>'lg:grid-cols-1',2=>'lg:grid-cols-2',3=>'lg:grid-cols-3'][$waves->count()] ?? 'lg:grid-cols-4' }}">
                @foreach ($waves as $w)
                    @php $state = $open ? $w->stateOn() : 'closed'; @endphp
                    <div @class(['card relative', 'ring-2 ring-brand-600' => $state === 'open', 'opacity-70' => $state === 'closed'])>
                        @if ($w->badge)<span class="badge absolute -top-3 right-4 bg-amber-400 text-amber-950">{{ $w->badge }}</span>@endif
                        <h3 class="text-lg font-bold">{{ $w->name }}</h3>
                        <p class="mt-1 text-sm text-slate-500">{{ $w->periodLabel() }}</p>
                        <p class="mt-4 text-2xl font-extrabold text-brand-700">Rp {{ number_format($w->totalFee(), 0, ',', '.') }}</p>
                        @if ($w->note)<p class="mt-1 flex items-center gap-1 text-sm text-emerald-700"><x-icon name="check" class="h-4 w-4" /> {{ $w->note }}</p>@endif
                        <p class="mt-4 text-sm font-semibold">
                            @if ($state === 'open') <span class="inline-flex items-center gap-1.5 text-brand-700"><x-icon name="check-circle" class="h-5 w-5" /> DIBUKA — segera daftar</span>
                            @elseif ($state === 'upcoming') <span class="text-slate-500">Segera dibuka</span>
                            @else <span class="text-slate-400">Periode berakhir</span> @endif
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 text-center">
                <button @click="detail = !detail" class="btn btn-light" x-text="detail ? 'Sembunyikan rincian biaya' : 'Lihat rincian biaya lengkap'"></button>
            </div>
            <div x-show="detail" x-cloak class="mt-6 overflow-x-auto rounded-2xl border border-slate-200">
                @php $labels = $waves->flatMap(fn ($w) => collect($w->fees)->pluck('label'))->unique()->values(); @endphp
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50"><tr>
                        <th class="th">Komponen</th>
                        @foreach ($waves as $w)<th class="th text-right">{{ $w->name }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($labels as $label)
                            <tr>
                                <td class="td font-medium">{{ $label }}</td>
                                @foreach ($waves as $w)
                                    @php $f = collect($w->fees)->firstWhere('label', $label); @endphp
                                    <td class="td text-right {{ $f && is_null($f['amount']) ? 'font-semibold text-emerald-700' : '' }}">{!! $f ? view('components.rp', ['v' => $f['amount']])->render() : '—' !!}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-brand-50 font-bold">
                            <td class="td">JUMLAH TOTAL</td>
                            @foreach ($waves as $w)<td class="td text-right">Rp {{ number_format($w->totalFee(), 0, ',', '.') }}</td>@endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-center text-sm italic text-slate-500">* {{ Setting::get('payment_note') }}</p>
        @endif
    </div>
</section>

{{-- BEASISWA --}}
@if ($scholarships->isNotEmpty())
<section id="beasiswa" class="bg-slate-50 py-20">
    <div class="mx-auto max-w-3xl px-5" x-data="{ open: null }">
        <div class="mb-10 text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Program Beasiswa</p>
            <h2 class="mt-2 text-3xl font-extrabold">Raih Impian dengan Beasiswa</h2>
        </div>
        <div class="space-y-3">
            @foreach ($scholarships as $s)
                <div class="card !p-0 overflow-hidden">
                    <button class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left" @click="open = open === {{ $s->id }} ? null : {{ $s->id }}">
                        <span><span class="block font-bold">{{ $s->title }}</span><span class="text-sm text-brand-700">{{ $s->highlight }}</span></span>
                        <svg class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open === {{ $s->id }} && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="open === {{ $s->id }}" x-cloak class="border-t border-slate-100 px-5 pb-5 pt-4 text-sm text-slate-600">
                        <p>{{ $s->description }}</p>
                        @if ($s->benefitList())
                            <ul class="mt-3 space-y-1.5">@foreach ($s->benefitList() as $b)<li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />{{ $b }}</li>@endforeach</ul>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-8 text-center"><a href="{{ $waLink }}" class="btn btn-dark" target="_blank" rel="noopener">Konsultasi Beasiswa</a></div>
    </div>
</section>
@endif

{{-- SYARAT & ALUR --}}
<section id="syarat" class="bg-white py-20">
    <div class="mx-auto max-w-5xl px-5">
        <h2 class="mb-10 text-center text-3xl font-extrabold">Syarat & Alur Pendaftaran</h2>
        <div class="grid gap-6 md:grid-cols-2">
            <div class="card">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-bold"><x-icon name="clipboard" class="h-6 w-6 text-brand-600" /> Syarat Pendaftaran</h3>
                <ul class="space-y-3 text-slate-700">@foreach (Setting::lines('requirements') as $l)<li class="flex gap-2"><x-icon name="check" class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $l }}</li>@endforeach</ul>
            </div>
            <div class="card">
                <h3 class="mb-4 flex items-center gap-2 text-lg font-bold"><x-icon name="map" class="h-6 w-6 text-brand-600" /> Alur Pendaftaran</h3>
                <ol class="space-y-3 text-slate-700">@foreach (Setting::lines('steps') as $i => $l)<li class="flex items-center gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white">{{ $i + 1 }}</span>{{ $l }}</li>@endforeach</ol>
            </div>
        </div>
        @if ($open)<div class="mt-8 text-center"><a href="{{ route('register') }}" class="btn btn-primary px-6 py-3">Buat Akun & Daftar Sekarang</a></div>@endif
    </div>
</section>

{{-- FASILITAS --}}
@if ($facilities->isNotEmpty())
<section id="fasilitas" class="bg-white py-20">
    <div class="mx-auto max-w-6xl px-5">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold">Fasilitas Sekolah</h2>
            <p class="mt-2 text-slate-500">Sarana belajar dan praktik yang dapat Anda gunakan</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($facilities as $f)
                <figure class="group overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="aspect-[4/3] overflow-hidden bg-slate-100"><img src="{{ asset($f->image) }}" alt="{{ $f->name }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105"></div>
                    <figcaption class="p-4"><h3 class="font-bold text-slate-900">{{ $f->name }}</h3>@if ($f->description)<p class="mt-1 text-sm text-slate-600">{{ $f->description }}</p>@endif</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- JURUSAN --}}
<section id="jurusan" class="bg-slate-50 py-20">
    <div class="mx-auto max-w-6xl px-5">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold">Program Keahlian</h2>
            <p class="mt-2 text-slate-500">Pilih jalur karir yang sesuai passion dan minat Anda</p>
        </div>
        <div class="grid gap-6 {{ [1=>'md:grid-cols-1',2=>'md:grid-cols-2'][$majors->count()] ?? 'md:grid-cols-3' }}">
            @foreach ($majors as $m)
                <div class="card overflow-hidden !p-0 transition hover:-translate-y-1 hover:shadow-lg">
                    @if ($m->image)<img src="{{ asset($m->image) }}" alt="{{ $m->name }}" loading="lazy" class="h-48 w-full object-cover">@endif
                    <div class="p-5">
                        <span class="badge bg-brand-100 text-brand-800">{{ $m->code }}</span>
                        <h3 class="mt-2 text-lg font-bold">{{ $m->name }}</h3>
                        <p class="text-sm font-medium text-brand-700">{{ $m->tagline }}</p>
                        @if ($m->description)<p class="mt-2 text-sm text-slate-600">{{ $m->description }}</p>@endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 overflow-hidden rounded-2xl bg-gradient-to-r from-brand-800 to-brand-600 text-white md:flex">
            <img src="{{ asset('img/jepang.jpg') }}" alt="Program Bahasa Jepang" loading="lazy" class="h-48 w-full object-cover md:h-auto md:w-2/5">
            <div class="p-8">
                <h3 class="text-2xl font-bold">{{ Setting::get('jp_title') }}</h3>
                <p class="mt-3 text-brand-50">{{ Setting::get('jp_text') }}</p>
                <div class="mt-5 flex flex-wrap gap-2 text-sm"><span class="badge bg-white/15">Sertifikasi JLPT</span><span class="badge bg-white/15">Budaya Kerja Jepang</span><span class="badge bg-white/15">Penempatan Kerja</span></div>
            </div>
        </div>
    </div>
</section>

{{-- ALUMNI --}}
<section class="bg-white py-16">
    <div class="mx-auto max-w-4xl px-5 text-center">
        <h2 class="text-2xl font-extrabold">Alumni Kami Telah Sukses</h2>
        <div class="mt-8 grid grid-cols-3 gap-4">
            @foreach ([['alumni_work', 'Langsung bekerja'], ['alumni_study', 'Melanjutkan kuliah'], ['alumni_business', 'Berwirausaha']] as [$k, $t])
                <div class="card"><p class="text-4xl font-extrabold text-brand-700">{{ Setting::get($k) }}%</p><p class="mt-1 text-sm text-slate-500">{{ $t }}</p></div>
            @endforeach
        </div>
    </div>
</section>

{{-- KONTAK --}}
<section id="kontak" class="bg-slate-900 py-16 text-white">
    <div class="mx-auto max-w-4xl px-5 text-center">
        <h2 class="text-2xl font-extrabold">Hubungi Kami</h2>
        <p class="mt-2 text-slate-300">Tim SPMB {{ $school }} siap membantu Anda.</p>
        <div class="mt-8 grid gap-4 text-left sm:grid-cols-2">
            <div class="rounded-2xl bg-white/5 p-5"><p class="flex items-center gap-1.5 text-xs uppercase tracking-wide text-slate-400"><x-icon name="phone" class="h-4 w-4" /> WhatsApp</p><p class="mt-1 text-xl font-bold">{{ Setting::get('contact_phone') }}</p><a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-primary mt-3">Chat via WhatsApp</a></div>
            <div class="rounded-2xl bg-white/5 p-5"><p class="flex items-center gap-1.5 text-xs uppercase tracking-wide text-slate-400"><x-icon name="map-pin" class="h-4 w-4" /> Alamat</p><p class="mt-1 leading-relaxed">{{ Setting::get('school_address') }}</p></div>
        </div>
        <p class="mt-10 text-xs text-slate-500">© {{ date('Y') }} {{ $school }}</p>
    </div>
</section>
@endsection
