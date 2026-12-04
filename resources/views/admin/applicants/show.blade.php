@extends('layouts.admin')
@section('page', 'Detail Pendaftar')
@section('content')
<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <div class="card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-xl font-bold">{{ $a->name }}</h2><p class="text-sm text-slate-500">{{ $a->registration_no }} · {{ $a->academicYear->name }} · <span class="font-semibold">{{ $a->statusLabel() }}</span></p></div>
                <div class="flex flex-wrap gap-2">
                    @unless ($a->isDraft())<a href="{{ route('admin.applicants.print', $a) }}" target="_blank" class="btn btn-light">🖨 Cetak</a>@endunless
                    @if ($a->status === 'submitted')
                        <form method="POST" action="{{ route('admin.applicants.verify', $a) }}">@csrf<button class="btn btn-primary">✓ Verifikasi</button></form>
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
                @if ($a->diploma_path)<a href="{{ route('admin.applicants.file', [$a, 'ijazah']) }}" target="_blank" class="btn btn-light self-start">📄 Buka ijazah / SKL</a>@endif
            </div>
        </div>
        @endif
    </div>

    <div class="space-y-5">
        <form method="POST" action="{{ route('admin.applicants.update', $a) }}" class="card space-y-3">
            @csrf @method('PUT')
            <h2 class="font-bold">Seleksi & catatan</h2>
            <div><label class="label">Status seleksi</label><select name="selection" class="field"><option value="">—</option><option value="fiks" @selected($a->selection === 'fiks')>FIKS</option><option value="cadangan" @selected($a->selection === 'cadangan')>CADANGAN</option></select></div>
            <div><label class="label">Gelombang</label><select name="wave_id" class="field"><option value="">—</option>@foreach ($a->academicYear->waves as $w)<option value="{{ $w->id }}" @selected($a->wave_id === $w->id)>{{ $w->name }}</option>@endforeach</select></div>
            <div><label class="label">Jurusan</label><select name="major_id" class="field"><option value="">—</option>@foreach ($majors as $m)<option value="{{ $m->id }}" @selected($a->major_id === $m->id)>{{ $m->name }}</option>@endforeach</select></div>
            <div><label class="label">Catatan internal</label><textarea name="admin_note" rows="3" class="field">{{ $a->admin_note }}</textarea></div>
            <button class="btn btn-primary w-full">Simpan</button>
        </form>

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
            <form method="POST" action="{{ route('admin.applicants.reset', $a) }}" onsubmit="return confirm('Reset password pendaftar ini?')">@csrf<button class="btn btn-light w-full">🔑 Reset password</button></form>
            @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('admin.applicants.destroy', $a) }}" onsubmit="return confirm('Hapus pendaftar beserta berkasnya? Tidak bisa dibatalkan.')">@csrf @method('DELETE')<button class="btn btn-danger w-full">Hapus pendaftar</button></form>
            @endif
        </div>
    </div>
</div>
@endsection
