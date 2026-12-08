@props(['name' => 'image', 'label' => 'Foto', 'current' => null])
<div x-data="{ src: @js($current ? asset($current) : null), fname: '' }">
    <label class="label">{{ $label }} <span class="text-xs text-slate-400">JPG/PNG/WEBP, maks 5 MB — ukuran dikecilkan otomatis</span></label>
    <div class="flex items-center gap-4">
        <div class="grid h-24 w-36 shrink-0 place-items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
            <img x-show="src" :src="src" alt="" class="h-full w-full object-cover">
            <x-icon name="camera" class="h-7 w-7 text-slate-300" x-show="!src" />
        </div>
        <div class="min-w-0">
            <label class="btn btn-light cursor-pointer">
                <x-icon name="upload" class="h-4 w-4" /> <span x-text="src ? 'Ganti foto' : 'Pilih foto'"></span>
                <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" class="sr-only"
                       @change="const f = $event.target.files[0]; if (f) { src = URL.createObjectURL(f); fname = f.name }">
            </label>
            <p class="mt-1 max-w-[16rem] truncate text-xs text-slate-500" x-text="fname" :title="fname"></p>
        </div>
    </div>
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
