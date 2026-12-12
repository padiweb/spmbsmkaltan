<div class="mb-6 flex gap-1 border-b border-slate-200 text-sm">
    @foreach ([['waves', 'Gelombang & periode', route('admin.years.show', $year)], ['options', 'Pilihan pendaftaran', route('admin.years.options', $year)]] as [$k, $t, $url])
        <a href="{{ $url }}" @class(['-mb-px border-b-2 px-4 py-2.5 font-semibold transition', 'border-brand-700 text-brand-700' => $active === $k, 'border-transparent text-slate-500 hover:text-slate-800' => $active !== $k])>{{ $t }}</a>
    @endforeach
</div>
