@extends('layouts.admin')
@section('page', 'Detail Pendaftar')
@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <div class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-xl font-bold">{{ $a->name }}</h2><p class="text-sm text-slate-500">{{ $a->registration_no }} · {{ $a->academicYear->name }} · <span class="font-semibold">{{ $a->statusLabel() }}</span></p></div>
                <div class="flex flex-wrap gap-2">
                    @unless ($a->isDraft())<a href="{{ route('admin.applicants.print', $a) }}" target="_blank" class="btn btn-light"><x-icon name="printer" class="h-4 w-4" /> Cetak</a>@endunless
                    @if ($a->status === 'submitted')
                        <form method="POST" action="{{ route('admin.applicants.verify', $a) }}">@csrf<button class="btn btn-primary"><x-icon name="check" class="h-4 w-4" /> Verifikasi</button></form>
                    @elseif ($a->isVerified())
                        <form method="POST" action="{{ route('admin.applicants.unverify', $a) }}" onsubmit="return confirm('Batalkan verifikasi?')">@csrf<button class="btn btn-light">Batalkan verifikasi</button></form>
                    @endif
                </div>
            </div>
            <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                @foreach ([
                    'WhatsApp' => \App\Support\Phone::local($a->phone), 'Tanggal lahir' => $a->birth_date?->translatedFormat('j F Y'), 'Jenis kelamin' => $a->gender,
                    'Asal sekolah' => $a->school_origin, 'Alamat' => $a->address, 'Orang tua' => $a->parent_name, 'WA orang tua' => \App\Support\Phone::local($a->parent_phone),
                    'Pekerjaan ortu' => $a->parent_job, 'Instagram' => $a->instagram, 'TikTok' => $a->tiktok, 'Dikirim' => $a->submitted_at?->translatedFormat('j F Y H:i'),
                    'Diverifikasi' => $a->verified_at ? $a->verified_at->translatedFormat('j F Y H:i').' oleh '.$a->verifier?->name : null,
                ] as $k => $v)
                    <div><dt class="text-slate-500">{{ $k }}</dt><dd class="font-medium">{{ $v ?: '—' }}</dd></div>
                @endforeach
            </dl>
        </div>

        @if ($a->photo_path || $a->diploma_path)
        <div class="card">
            <h2 class="mb-3 font-bold">Berkas</h2>
            <div class="flex flex-wrap gap-4">
                @if ($a->photo_path)<a href="{{ route('admin.applicants.file', [$a, 'foto']) }}" target="_blank"><img src="{{ route('admin.applicants.file', [$a, 'foto']) }}" class="h-44 rounded-lg border object-cover" alt="Foto"><span class="mt-1 block text-center text-xs text-slate-500">Pas foto</span></a>@endif
                @if ($a->diploma_path)<a href="{{ route('admin.applicants.file', [$a, 'ijazah']) }}" target="_blank" class="btn btn-light self-start"><x-icon name="document" class="h-4 w-4" /> Buka Ijazah SD / SKL SMP</a>@endif
            </div>
        </div>
        @endif
    </div>

    <div class="space-y-5">
        <form method="POST" action="{{ route('admin.applicants.update', $a) }}" class="card space-y-3">
            @csrf @method('PUT')
            <h2 class="font-bold">Seleksi & catatan</h2>
            <div><label class="label">Pilihan pendaftaran</label><select name="registration_option_id" class="field"><option value="">—</option>@foreach ($a->academicYear->options as $o)<option value="{{ $o->id }}" @selected($a->registration_option_id === $o->id)>{{ $o->label }}</option>@endforeach</select></div>
            <div><label class="label">Gelombang</label><select name="wave_id" class="field"><option value="">—</option>@foreach ($a->academicYear->waves as $w)<option value="{{ $w->id }}" @selected($a->wave_id === $w->id)>{{ $w->name }}</option>@endforeach</select></div>
            <div><label class="label">Jurusan</label><select name="major_id" class="field"><option value="">—</option>@foreach ($majors as $m)<option value="{{ $m->id }}" @selected($a->major_id === $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div><label class="label">Beasiswa</label><select name="scholarship_id" class="field"><option value="">—</option>@foreach (\App\Models\Scholarship::orderBy('sort')->get() as $s)<option value="{{ $s->id }}" @selected($a->scholarship_id === $s->id)>{{ $s->title }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Potongan (Rp)</label><input name="discount_amount" value="{{ $a->discount_amount ?: '' }}" class="field" inputmode="numeric" placeholder="0"></div>
                <div><label class="label">Keterangan</label><input name="discount_note" value="{{ $a->discount_note }}" class="field" placeholder="mis. voucher"></div>
            </div>
            @if ($a->wave)<p class="text-xs text-slate-500">Biaya {{ $a->wave->name }}: Rp {{ number_format($a->wave->totalFee(), 0, ',', '.') }} → dibayar <b>Rp {{ number_format($a->feeAfterDiscount(), 0, ',', '.') }}</b></p>@endif
            <div><label class="label">Catatan internal</label><textarea name="admin_note" rows="3" class="field">{{ $a->admin_note }}</textarea></div>
            <button class="btn btn-primary w-full">Simpan</button>
        </form>

        @unless ($a->isDraft())
        <div class="card">
            <h2 class="mb-2 font-bold">Daftar ulang</h2>
            @if ($a->reenrolled_at)
                <p class="text-sm text-emerald-700"><x-icon name="check-circle" class="mr-1 inline h-4 w-4" />Sudah daftar ulang · {{ $a->reenrolled_at->translatedFormat('j F Y H:i') }}</p>
                <form method="POST" action="{{ route('admin.applicants.reenroll', $a) }}" class="mt-3">@csrf<input type="hidden" name="undo" value="1"><button class="btn btn-light w-full">Batalkan daftar ulang</button></form>
            @else
                <p class="text-sm text-slate-500">Belum daftar ulang.</p>
                <form method="POST" action="{{ route('admin.applicants.reenroll', $a) }}" class="mt-3">@csrf<button class="btn btn-primary w-full">Tandai sudah daftar ulang</button></form>
            @endif
        </div>
        @endunless

        <form method="POST" action="{{ route('admin.applicants.checklist', $a) }}" class="card space-y-2">
            @csrf
            <h2 class="font-bold">Checklist berkas fisik</h2>
            @foreach (\App\Models\Applicant::CHECKLIST as $k => $label)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="c[{{ $k }}]" value="1" @checked(in_array($k, $a->checklist ?? []))> {{ $label }}</label>
            @endforeach
            <button class="btn btn-light w-full">Simpan checklist</button>
        </form>

        <div class="card space-y-2">
            <h2 class="font-bold">Tindakan</h2>
            <form method="POST" action="{{ route('admin.applicants.reset', $a) }}" onsubmit="return confirm('Reset password pendaftar ini?')">@csrf<button class="btn btn-light w-full"><x-icon name="key" class="h-4 w-4" /> Reset password</button></form>
            @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('admin.applicants.destroy', $a) }}" onsubmit="return confirm('Hapus pendaftar beserta berkasnya? Tidak bisa dibatalkan.')">@csrf @method('DELETE')<button class="btn btn-danger w-full">Hapus pendaftar</button></form>
            @endif
        </div>
    </div>
</div>
@endsection
