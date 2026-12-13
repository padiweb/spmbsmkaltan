<div class="mb-5">
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <a href="{{ route('admin.years.index') }}" class="inline-flex items-center gap-1 text-[13px] font-semibold text-slate-500 hover:text-brand-700"><x-icon name="arrow-right" class="h-3.5 w-3.5 rotate-180" /> Tahun ajaran</a>
        <span class="text-slate-300">/</span>
        <span class="text-[13px] font-bold text-slate-900">{{ $year->name }}</span>
        @if ($year->is_active)<span class="badge bg-emerald-100 text-emerald-800">Aktif</span>@endif
        <div class="ml-auto flex items-center gap-1">
            @unless ($year->is_active)
                <form method="POST" action="{{ route('admin.years.activate', $year) }}">@csrf<button class="act">Aktifkan</button></form>
            @endunless
            <form method="POST" action="{{ route('admin.years.destroy', $year) }}" onsubmit="return confirm('Hapus tahun ajaran ini?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form>
        </div>
    </div>
    <div class="mt-3 flex gap-1 border-b border-slate-200 text-[13px]">
        @foreach ([['waves', 'Gelombang & periode', route('admin.years.show', $year)], ['options', 'Pilihan pendaftaran', route('admin.years.options', $year)]] as [$k, $t, $url])
            <a href="{{ $url }}" @class(['-mb-px border-b-2 px-3.5 py-2 font-semibold transition', 'border-brand-700 text-brand-700' => $active === $k, 'border-transparent text-slate-500 hover:text-slate-800' => $active !== $k])>{{ $t }}</a>
        @endforeach
    </div>
</div>
