@php use App\Models\Setting; @endphp
@extends('layouts.app')
@section('title', 'Portal Pendaftar — '.Setting::get('school_name'))
@section('body')
<div class="mx-auto max-w-3xl space-y-5 p-4 pb-16 md:p-8">
    {{-- progres --}}
    @php
        $steps = [['Daftar akun', true], ['Isi formulir', ! $a->isDraft()], ['Verifikasi', $a->isVerified()]];
    @endphp
    <div class="card">
        <div class="flex items-center justify-between">
            @foreach ($steps as $i => [$label, $done])
                <div class="flex flex-1 flex-col items-center gap-1 text-center">
                    <span @class(['grid h-9 w-9 place-items-center rounded-full text-sm font-bold', 'bg-brand-600 text-white' => $done, 'bg-slate-200 text-slate-500' => ! $done])>@if ($done)<x-icon name="check" class="h-5 w-5" />@else{{ $i + 1 }}@endif</span>
                    <span class="text-xs font-medium text-slate-600">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card flex items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold">Halo, {{ $a->name }}</h1>
            <p class="text-sm text-slate-500">No. Pendaftaran <strong>{{ $a->registration_no }}</strong> · Tahun ajaran {{ $year->name }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-light">Keluar</button></form>
    </div>

    <x-flash />

    @if ($a->isVerified())
        <div class="card border-emerald-300 bg-emerald-50">
            <h2 class="flex items-center gap-2 text-lg font-bold text-emerald-800"><x-icon name="check-circle" class="h-6 w-6" /> PENDAFTARAN DITERIMA</h2>
            <p class="text-sm text-emerald-700">Data Anda sudah terverifikasi oleh panitia. Cetak bukti pendaftaran dan bawa saat <b>daftar ulang</b> — panitia cukup memindai kode QR di bukti tersebut.</p>
            @if ($a->reenrolled_at)<p class="mt-2 flex items-center gap-1 text-sm font-semibold text-emerald-800"><x-icon name="check-circle" class="h-4 w-4" /> Daftar ulang tercatat {{ $a->reenrolled_at->translatedFormat('j F Y') }}</p>@endif
            <a href="{{ route('portal.proof') }}" target="_blank" class="btn btn-primary mt-3">Cetak Bukti Pendaftaran</a>
        </div>
    @elseif ($a->isDraft() && $year->acceptsRegistration())
        <div class="card border-brand-200 bg-brand-50">
            <h2 class="flex items-center gap-2 text-lg font-bold text-brand-800"><x-icon name="info" class="h-6 w-6" /> Pendaftaran Anda belum selesai</h2>
            <p class="mt-1 text-sm text-slate-700">Akun sudah dibuat, tetapi Anda <b>baru terdaftar setelah mengisi formulir di bawah dan menekan tombol "Simpan & Kirim Pendaftaran"</b>.</p>
        </div>
    @elseif (! $a->isDraft())
        <div class="card border-amber-300 bg-amber-50">
            <h2 class="flex items-center gap-2 text-lg font-bold text-amber-800"><x-icon name="clock" class="h-6 w-6" /> MENUNGGU VERIFIKASI</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900">
                <li>Segera serahkan <b>Ijazah SD atau Akta Kelahiran asli</b> ke {{ Setting::get('school_name') }} untuk diverifikasi.</li>
                <li>Cetak atau simpan bukti pendaftaran sementara di bawah ini.</li>
            </ul>
            <a href="{{ route('portal.proof') }}" target="_blank" class="btn btn-dark mt-3">Cetak Bukti Sementara</a>
        </div>
    @endif

    @if ($a->isDraft())
        @if (! $year->acceptsRegistration())
            <div class="card text-center text-slate-600">Pendaftaran sedang ditutup.</div>
        @else
        <form method="POST" action="{{ route('portal.submit') }}" enctype="multipart/form-data" novalidate data-live class="space-y-5"
              x-data="{ sel: @js(old('selection', '')), vouchers: @js($choices->filter(fn ($c) => $c->o->needsVoucher())->pluck('o.code')->values()) }">
            @csrf

            <div data-summary hidden class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <p class="flex items-center gap-2 font-bold"><x-icon name="x-mark" class="h-5 w-5" /> Ada <span data-summary-count>0</span> isian yang perlu diperbaiki</p>
                <ul class="mt-2 list-disc space-y-1 pl-6"></ul>
            </div>

            <div class="card">
                <h2 class="mb-4 flex items-center gap-2 font-bold"><x-icon name="user" class="h-5 w-5 text-brand-600" /> Data Pribadi</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="birth_date" type="date" label="Tanggal lahir" rules="required|date" />
                    <div>
                        <label class="label" for="f-gender">Jenis kelamin</label>
                        <select id="f-gender" name="gender" class="field" data-rules="required" data-label="Jenis kelamin" @if($errors->has('gender')) data-state="invalid" @endif>
                            <option value="">— Pilih —</option>@foreach (['Laki-laki', 'Perempuan'] as $g)<option @selected(old('gender') === $g)>{{ $g }}</option>@endforeach
                        </select>
                        <p class="err" data-error-for="gender" role="alert" @unless($errors->has('gender')) hidden @endunless>{{ $errors->first('gender') }}</p>
                    </div>
                    <div class="sm:col-span-2"><x-input name="school_origin" label="Asal sekolah" rules="required|min:3|max:150" placeholder="Nama SMP / MTs asal" autocomplete="off" /></div>
                    <div class="sm:col-span-2"><x-input name="address" label="Alamat lengkap" rules="required|min:10|max:500" :area="true" placeholder="Jalan, RT/RW, desa, kecamatan" hint="Tulis selengkap mungkin: jalan, RT/RW, desa, kecamatan." /></div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 flex items-center gap-2 font-bold"><x-icon name="academic-cap" class="h-5 w-5 text-brand-600" /> Pilihan Jurusan</h2>
                <select name="major_id" class="field" data-rules="required" data-label="Jurusan" @if($errors->has('major_id')) data-state="invalid" @endif>
                    <option value="">— Pilih kompetensi keahlian —</option>
                    @foreach ($majors as $m)<option value="{{ $m->id }}" @selected(old('major_id') == $m->id)>{{ $m->name }} ({{ $m->code }})</option>@endforeach
                </select>
                <p class="err" data-error-for="major_id" role="alert" @unless($errors->has('major_id')) hidden @endunless>{{ $errors->first('major_id') }}</p>
            </div>

            <div class="card">
                <h2 class="mb-4 flex items-center gap-2 font-bold"><x-icon name="users" class="h-5 w-5 text-brand-600" /> Data Orang Tua / Wali</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="parent_name" label="Nama orang tua / wali" rules="required|min:3|max:120" autocomplete="off" />
                    <x-input name="parent_phone" type="tel" label="No. WhatsApp orang tua" rules="phoneopt" :phone="true" placeholder="08xxxxxxxxxx" hint="Boleh dikosongkan atau diisi tanda - bila tidak ada." />
                    <div class="sm:col-span-2"><x-input name="parent_job" label="Pekerjaan orang tua / wali" rules="max:100" autocomplete="off" /></div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 flex items-center gap-2 font-bold"><x-icon name="at-symbol" class="h-5 w-5 text-brand-600" /> Media Sosial <span class="text-xs font-normal text-slate-400">(opsional)</span></h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="instagram" label="Instagram" rules="handle" placeholder="@username" />
                    <x-input name="tiktok" label="TikTok" rules="handle" placeholder="@username" />
                </div>
            </div>

            <div class="card">
                <h2 class="mb-1 flex items-center gap-2 font-bold"><x-icon name="paper-clip" class="h-5 w-5 text-brand-600" /> Upload Berkas</h2>
                <div class="mb-4 mt-3 rounded-xl border border-brand-100 bg-brand-50 p-4 text-sm text-slate-700">
                    <p class="flex items-center gap-2 font-bold text-brand-800"><x-icon name="info" class="h-5 w-5" /> Siapkan 2 berkas berikut</p>
                    <dl class="mt-2 space-y-3">
                        <div><dt class="font-semibold">1. Pas foto</dt><dd class="text-slate-600">Foto terbaru, wajah terlihat jelas menghadap depan, berpakaian sopan. Warna latar bebas. Hindari filter berlebihan. Format JPG/PNG.</dd></div>
                        <div><dt class="font-semibold">2. Ijazah SD/MI <u>atau</u> SKL kelulusan SMP/MTs</dt><dd class="text-slate-600">Unggah <b>salah satu</b>: ijazah SD/MI, atau SKL (Surat Keterangan Lulus) SMP/MTs bila ijazah SMP belum terbit. Foto/scan harus utuh, tidak terpotong, dan tulisannya terbaca. Boleh JPG, PNG, atau PDF.</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-slate-500">Maksimal 5 MB per berkas. Dokumen asli tetap diserahkan ke sekolah saat verifikasi.</p>
                </div>
                <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                    <x-upload name="photo" label="Pas foto" icon="camera" pick="Pilih / ambil foto" formats="JPG, PNG, WEBP · maks 5 MB" />
                    <x-upload name="diploma" label="Ijazah SD/MI atau SKL SMP/MTs" icon="document" ext="jpg,jpeg,png,webp,pdf" accept="image/jpeg,image/png,image/webp,application/pdf" pick="Pilih berkas" formats="JPG, PNG, PDF · maks 5 MB" />
                </div>
            </div>

            <div class="card">
                <h2 class="mb-1 flex items-center gap-2 font-bold"><x-icon name="check-circle" class="h-5 w-5 text-brand-600" /> Pilihan Pendaftaran</h2>
                <p class="mb-4 text-sm text-slate-500">Pilih jalur pendaftaran Anda. Gelombang dan biaya ditentukan otomatis berdasarkan tanggal Anda mengirim formulir.</p>
                <div data-field data-kind="radio" data-name="selection" data-rules="required" data-label="Pilihan pendaftaran" class="grid gap-3 rounded-2xl border border-transparent sm:grid-cols-2" @if($errors->has('selection')) data-state="invalid" @endif>
                    @foreach ($choices as $c)
                        <label @class(['block rounded-2xl border-2 p-4 transition', 'cursor-pointer hover:border-brand-500' => ! $c->blocked, 'cursor-not-allowed opacity-60' => $c->blocked])
                               :class="sel === '{{ $c->o->code }}' ? 'border-brand-700 bg-brand-50 shadow-sm' : 'border-slate-200 bg-white'">
                            <span class="flex items-center justify-between gap-2">
                                <span class="font-extrabold text-slate-900">{{ $c->o->label }}</span>
                                <input type="radio" name="selection" value="{{ $c->o->code }}" x-model="sel" class="h-4 w-4 accent-brand-700" @disabled($c->blocked)>
                            </span>
                            @if ($c->o->description)<span class="mt-1 block text-xs text-slate-600">{{ $c->o->description }}</span>@endif
                            <span class="mt-2 block space-y-0.5 text-xs">
                                @if ($c->blocked)
                                    <span class="block font-semibold text-red-600">Belum tersedia — belum ada gelombang yang dibuka.</span>
                                @else
                                    <span class="block font-semibold text-brand-800">{{ $c->wave ? 'Masuk '.$c->wave->name : 'Gelombang ditetapkan panitia' }}@if ($c->fee !== null) · Rp {{ number_format($c->fee, 0, ',', '.') }}@endif</span>
                                    @if ($c->discount)<span class="block text-emerald-700">Sudah termasuk potongan Rp {{ number_format($c->discount, 0, ',', '.') }}</span>
                                    @elseif ($c->o->discount_type === 'percent')<span class="block text-emerald-700">{{ $c->o->discountLabel() }} (dihitung saat gelombang ditetapkan)</span>@endif
                                    @if ($c->o->scholarship)<span class="block text-emerald-700">Beasiswa: {{ $c->o->scholarship->title }}</span>@endif
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="err mt-2" data-error-for="selection" role="alert" @unless($errors->has('selection')) hidden @endunless>{{ $errors->first('selection') }}</p>

                <div x-show="vouchers.includes(sel)" x-cloak x-transition class="mt-4">
                    <label class="label" for="f-voucher_code">Kode voucher</label>
                    <input id="f-voucher_code" name="voucher_code" value="{{ old('voucher_code') }}" class="field uppercase" placeholder="Masukkan kode voucher" autocomplete="off" @if($errors->has('voucher_code')) data-state="invalid" @endif>
                    <p class="err" data-error-for="voucher_code" role="alert" @unless($errors->has('voucher_code')) hidden @endunless>{{ $errors->first('voucher_code') }}</p>
                </div>
            </div>

            <div class="sticky bottom-0 z-20 -mx-4 border-t border-slate-200 bg-white/95 p-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
                <button data-submit data-busy="Mengirim…" class="btn btn-primary w-full py-3.5 text-base">SIMPAN & KIRIM PENDAFTARAN</button>
            </div>
            <p class="text-center text-xs text-slate-500">Data tidak dapat diubah sendiri setelah dikirim. Hubungi panitia bila ada kesalahan.</p>
        </form>
        @endif
    @else
        <div class="card">
            <h2 class="mb-3 font-bold">Ringkasan Data</h2>
            <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                @foreach ([
                    'Pilihan pendaftaran' => $a->selectionLabel(), 'Gelombang' => $a->wave?->name ?? 'Ditetapkan panitia', 'Jurusan' => $a->major?->name ?? '—',
                    'Total biaya' => $a->wave ? 'Rp '.number_format($a->feeAfterDiscount(), 0, ',', '.').($a->discount_amount ? ' (potongan Rp '.number_format($a->discount_amount, 0, ',', '.').')' : '') : '—',
                    'Asal sekolah' => $a->school_origin, 'Tanggal lahir' => $a->birth_date?->translatedFormat('j F Y'), 'Orang tua' => $a->parent_name.($a->parent_job ? ' ('.$a->parent_job.')' : ''),
                    'WA orang tua' => \App\Support\Phone::local($a->parent_phone) ?: '-', 'Alamat' => $a->address,
                ] as $k => $v)
                    <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
@endsection
