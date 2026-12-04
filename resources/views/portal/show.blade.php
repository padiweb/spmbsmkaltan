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
                    <span @class(['grid h-9 w-9 place-items-center rounded-full text-sm font-bold', 'bg-brand-700 text-white' => $done, 'bg-slate-200 text-slate-500' => ! $done])>{{ $done ? '✓' : $i + 1 }}</span>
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
            <h2 class="text-lg font-bold text-emerald-800">✅ PENDAFTARAN DITERIMA</h2>
            <p class="text-sm text-emerald-700">Data Anda sudah terverifikasi oleh panitia.</p>
            <a href="{{ route('portal.proof') }}" target="_blank" class="btn btn-primary mt-3">Cetak Bukti Pendaftaran</a>
        </div>
    @elseif (! $a->isDraft())
        <div class="card border-amber-300 bg-amber-50">
            <h2 class="text-lg font-bold text-amber-800">⏳ MENUNGGU VERIFIKASI</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-900">
                <li>Segera serahkan <b>ijazah / SKL asli</b> ke {{ Setting::get('school_name') }} untuk diverifikasi.</li>
                <li>Cetak atau simpan bukti pendaftaran sementara di bawah ini.</li>
            </ul>
            <a href="{{ route('portal.proof') }}" target="_blank" class="btn btn-dark mt-3">Cetak Bukti Sementara</a>
        </div>
    @endif

    @if ($a->isDraft())
        @if (! $year->registration_open)
            <div class="card text-center text-slate-600">Pendaftaran sedang ditutup.</div>
        @else
        <form method="POST" action="{{ route('portal.submit') }}" enctype="multipart/form-data" class="space-y-5" x-data="{ sel: '{{ old('selection') }}' }">
            @csrf
            <div class="card">
                <h2 class="mb-4 font-bold">👤 Data Pribadi</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Tanggal lahir</label><input type="date" name="birth_date" value="{{ old('birth_date') }}" class="field" required>@error('birth_date')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Jenis kelamin</label>
                        <select name="gender" class="field" required><option value="">— Pilih —</option>@foreach (['Laki-laki', 'Perempuan'] as $g)<option @selected(old('gender') === $g)>{{ $g }}</option>@endforeach</select>
                    </div>
                    <div class="sm:col-span-2"><label class="label">Asal sekolah</label><input name="school_origin" value="{{ old('school_origin') }}" class="field" placeholder="Nama SMP / MTs asal" required></div>
                    <div class="sm:col-span-2"><label class="label">Alamat lengkap</label><textarea name="address" rows="2" class="field" placeholder="Jalan, RT/RW, desa, kecamatan" required>{{ old('address') }}</textarea></div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 font-bold">🎓 Pilihan Jurusan</h2>
                <select name="major_id" class="field" required>
                    <option value="">— Pilih kompetensi keahlian —</option>
                    @foreach ($majors as $m)<option value="{{ $m->id }}" @selected(old('major_id') == $m->id)>{{ $m->name }} ({{ $m->code }})</option>@endforeach
                </select>
                @error('major_id')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div class="card">
                <h2 class="mb-4 font-bold">👪 Data Orang Tua / Wali</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Nama orang tua</label><input name="parent_name" value="{{ old('parent_name') }}" class="field" required></div>
                    <div><label class="label">No. WhatsApp orang tua</label><input name="parent_phone" type="tel" inputmode="numeric" value="{{ old('parent_phone') }}" class="field" required>@error('parent_phone')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="label">Pekerjaan orang tua</label><input name="parent_job" value="{{ old('parent_job') }}" class="field" required></div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 font-bold">📱 Media Sosial <span class="text-xs font-normal text-slate-400">(opsional)</span></h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Instagram</label><input name="instagram" value="{{ old('instagram') }}" class="field" placeholder="@username">@error('instagram')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">TikTok</label><input name="tiktok" value="{{ old('tiktok') }}" class="field" placeholder="@username">@error('tiktok')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 font-bold">📎 Upload Berkas</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div x-data="{ name: '' }">
                        <label class="label">Pas foto (JPG/PNG, maks 5 MB)</label>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="field" required @change="name = $event.target.files[0]?.name || ''">
                        @error('photo')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Ijazah / SKL (foto atau PDF, maks 5 MB)</label>
                        <input type="file" name="diploma" accept="image/jpeg,image/png,image/webp,application/pdf" class="field" required>
                        @error('diploma')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <h2 class="mb-4 font-bold">✅ Konfirmasi Pendaftaran</h2>
                <select name="selection" class="field" x-model="sel" required>
                    <option value="">— Pilih status pendaftaran —</option>
                    <option value="fiks">FIKS (yakin mendaftar)</option>
                    <option value="cadangan">CADANGAN</option>
                </select>
                @error('selection')<p class="err">{{ $message }}</p>@enderror
                <div x-show="sel === 'fiks'" x-cloak class="mt-3 rounded-lg p-3 text-sm {{ $currentWave ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700' }}">
                    @if ($currentWave)
                        Anda akan masuk <b>{{ $currentWave->name }}</b> — total biaya Rp {{ number_format($currentWave->totalFee(), 0, ',', '.') }}.
                    @else
                        Saat ini tidak ada gelombang yang dibuka untuk pendaftaran FIKS.
                    @endif
                </div>
                <div x-show="sel === 'cadangan'" x-cloak class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
                    Status cadangan: data Anda tersimpan, gelombang ditetapkan panitia saat Anda mengonfirmasi menjadi FIKS.
                </div>
            </div>

            <button class="btn btn-primary w-full py-3.5 text-base">SIMPAN & KIRIM PENDAFTARAN</button>
            <p class="text-center text-xs text-slate-500">Data tidak dapat diubah sendiri setelah dikirim. Hubungi panitia bila ada kesalahan.</p>
        </form>
        @endif
    @else
        <div class="card">
            <h2 class="mb-3 font-bold">Ringkasan Data</h2>
            <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                @foreach ([
                    'Status seleksi' => $a->selectionLabel(), 'Gelombang' => $a->wave?->name ?? '—', 'Jurusan' => $a->major?->name ?? '—',
                    'Asal sekolah' => $a->school_origin, 'Tanggal lahir' => $a->birth_date?->translatedFormat('j F Y'), 'Orang tua' => $a->parent_name.' ('.$a->parent_job.')',
                    'WA orang tua' => \App\Support\Phone::local($a->parent_phone), 'Alamat' => $a->address,
                ] as $k => $v)
                    <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
    @endif
</div>
@endsection
