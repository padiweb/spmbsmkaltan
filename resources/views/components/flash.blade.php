@if (session('ok'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('ok') }}</div>
@endif
@if (session('temp_password'))
    <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        Password sementara (tampil sekali, berikan ke pendaftar): <code class="rounded bg-white px-2 py-0.5 font-mono text-base font-bold">{{ session('temp_password') }}</code>
    </div>
@endif
@if ($errors->any() && ! $errors->has('phone') && ! $errors->has('username'))
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
