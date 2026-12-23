@props(['name', 'label', 'icon' => 'document', 'ext' => 'jpg,jpeg,png,webp', 'accept' => 'image/jpeg,image/png,image/webp', 'pick' => 'Pilih dari file', 'camera' => null, 'formats' => 'JPG, PNG, WEBP · maks 5 MB'])
<div x-data="dropzone()" data-field data-name="{{ $name }}" @if($errors->has($name)) data-state="invalid" @endif
     class="min-w-0 overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-4 transition [&[data-state=valid]]:border-emerald-500 [&[data-state=valid]]:bg-emerald-50/40"
     :class="over && '!border-brand-600 !bg-brand-50'"
     @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="drop($event, $refs.input)">
    <p class="label !mb-3">{{ $label }}</p>
    <input x-ref="input" id="f-{{ $name }}" type="file" name="{{ $name }}" accept="{{ $accept }}" data-rules="required|file" data-ext="{{ $ext }}" data-max-mb="5" data-label="{{ $label }}" class="sr-only" @change="pick($el)" aria-describedby="e-{{ $name }}">

    @if ($camera)
        <input x-ref="cam" type="file" accept="image/*" capture="{{ $camera }}" class="sr-only" tabindex="-1" aria-hidden="true" @change="fromCamera($el, $refs.input)">
    @endif

    {{-- belum ada berkas --}}
    <div x-show="!file" class="flex flex-col items-center gap-2 py-3 text-center">
        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-brand-700"><x-icon :name="$icon" class="h-7 w-7" /></span>
        <p class="text-sm font-semibold text-slate-800">Seret berkas ke sini, atau</p>
        <div class="flex flex-wrap justify-center gap-2">
            @if ($camera)<button type="button" class="btn btn-primary" @click="$refs.cam.click()"><x-icon name="camera" class="h-4 w-4" /> Ambil foto</button>@endif
            <button type="button" class="btn {{ $camera ? 'btn-light' : 'btn-primary' }}" @click="$refs.input.click()"><x-icon name="upload" class="h-4 w-4" /> {{ $pick }}</button>
        </div>
        <p class="text-xs text-slate-500">{{ $formats }}</p>
    </div>

    {{-- berkas terpilih --}}
    <div x-show="file" x-cloak class="flex min-w-0 items-center gap-3">
        <template x-if="preview"><img :src="preview" alt="Pratinjau" class="h-20 w-16 shrink-0 rounded-lg border border-slate-200 object-cover"></template>
        <template x-if="!preview"><span class="grid h-20 w-16 shrink-0 place-items-center rounded-lg border border-slate-200 bg-white text-brand-700"><x-icon name="document" class="h-8 w-8" /></span></template>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-slate-800" x-text="file?.name" :title="file?.name"></p>
            <p class="text-xs text-slate-500" x-text="size()"></p>
            <div class="mt-2 flex gap-2">
                @if ($camera)<button type="button" class="btn btn-light !px-3 !py-1.5 text-xs" @click="$refs.cam.click()">Foto ulang</button>@endif
                <button type="button" class="btn btn-light !px-3 !py-1.5 text-xs" @click="$refs.input.click()">{{ $camera ? 'Pilih file' : 'Ganti' }}</button>
                <button type="button" class="btn btn-light !px-3 !py-1.5 text-xs text-red-600" @click="clear($refs.input)">Hapus</button>
            </div>
        </div>
    </div>
    <p id="e-{{ $name }}" class="err mt-2 break-words" data-error-for="{{ $name }}" role="alert" @unless($errors->has($name)) hidden @endunless>{{ $errors->first($name) }}</p>
    @if ($errors->has($name))<p class="mt-1 text-xs text-slate-500">Pilih ulang berkas — demi keamanan, berkas tidak tersimpan saat ada isian yang salah.</p>@endif
</div>
