<div class="grid gap-3 sm:grid-cols-3">
    <div><label class="label">Nama</label><input name="name" value="{{ $w?->name }}" class="field" required></div>
    <div><label class="label">Mulai</label><input type="date" name="starts_on" value="{{ $w?->starts_on?->toDateString() }}" class="field" required></div>
    <div><label class="label">Berakhir <span class="text-xs text-slate-400">(kosong = sampai ditutup)</span></label><input type="date" name="ends_on" value="{{ $w?->ends_on?->toDateString() }}" class="field"></div>
    <div><label class="label">Label kecil <span class="text-xs text-slate-400">(opsional)</span></label><input name="badge" value="{{ $w?->badge }}" class="field" placeholder="BEST DEAL"></div>
    <div class="sm:col-span-2"><label class="label">Catatan <span class="text-xs text-slate-400">(opsional)</span></label><input name="note" value="{{ $w?->note }}" class="field" placeholder="Hemat hingga 1,3 juta"></div>
</div>
<div class="mt-4">
    <p class="label">Komponen biaya</p>
    <template x-for="(f, i) in fees" :key="i">
        <div class="mb-2 flex gap-2">
            <input :name="`fees[${i}][label]`" x-model="f.label" class="field" placeholder="Nama komponen">
            <input :name="`fees[${i}][amount]`" x-model="f.amount" class="field !w-44" inputmode="numeric" placeholder="Kosong = GRATIS">
            <button type="button" class="btn btn-light px-3" @click="fees.splice(i, 1)" aria-label="Hapus baris"><x-icon name="x-mark" class="h-4 w-4" /></button>
        </div>
    </template>
    <button type="button" class="btn btn-light !py-1.5" @click="fees.push({label: '', amount: ''})">+ Tambah komponen</button>
</div>
