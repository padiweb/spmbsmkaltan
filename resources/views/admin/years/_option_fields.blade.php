@php use App\Models\RegistrationOption as RO; @endphp
<div class="grid gap-3 sm:grid-cols-2">
    <div><label class="label">Nama pilihan</label><input name="label" value="{{ $o?->label }}" class="field" placeholder="mis. FIKS, CADANGAN, Voucher Alumni" required></div>
    <div><label class="label">Penjelasan untuk calon siswa</label><input name="description" value="{{ $o?->description }}" class="field" placeholder="Kalimat singkat yang tampil di formulir"></div>
    <div class="sm:col-span-2">
        <label class="label">Masuk ke gelombang mana (dihitung saat siswa mendaftar)</label>
        <select name="wave_rule" class="field">@foreach (RO::WAVE_RULES as $k => $t)<option value="{{ $k }}" @selected(($o?->wave_rule ?? 'none') === $k)>{{ $t }}</option>@endforeach</select>
    </div>
    <div><label class="label">Potongan biaya</label><select name="discount_type" class="field">@foreach (RO::DISCOUNT_TYPES as $k => $t)<option value="{{ $k }}" @selected(($o?->discount_type ?? 'none') === $k)>{{ $t }}</option>@endforeach</select></div>
    <div><label class="label">Besar potongan <span class="text-xs text-slate-400">(Rp atau %)</span></label><input name="discount_value" value="{{ $o?->discount_value ?: '' }}" class="field" inputmode="numeric" placeholder="0"></div>
    <div><label class="label">Beasiswa terkait <span class="text-xs text-slate-400">(opsional)</span></label><select name="scholarship_id" class="field"><option value="">—</option>@foreach ($scholarships as $s)<option value="{{ $s->id }}" @selected($o?->scholarship_id === $s->id)>{{ $s->title }}</option>@endforeach</select></div>
    <div><label class="label">Kode voucher <span class="text-xs text-slate-400">(kosong = tanpa kode)</span></label><input name="voucher_code" value="{{ $o?->voucher_code }}" class="field uppercase" placeholder="mis. ALUMNI2027" autocomplete="off"></div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" @checked($o ? $o->is_active : true)> Tampilkan di formulir pendaftaran</label>
</div>
