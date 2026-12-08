@props(['name', 'label', 'rules' => 'required', 'type' => 'text', 'hint' => null, 'value' => null, 'placeholder' => null, 'phone' => false, 'area' => false, 'autocomplete' => null, 'maxlength' => null])
@php $req = str_contains($rules, 'required'); @endphp
<div>
    <label class="label" for="f-{{ $name }}">{{ $label }} @unless ($req)<span class="font-normal text-slate-400">(opsional)</span>@endunless</label>
    @if ($area)
        <textarea id="f-{{ $name }}" name="{{ $name }}" rows="2" data-rules="{{ $rules }}" data-label="{{ $label }}" @if($errors->has($name)) data-state="invalid" @endif placeholder="{{ $placeholder }}" maxlength="{{ $maxlength }}" class="field" aria-describedby="e-{{ $name }}">{{ old($name, $value) }}</textarea>
    @else
        <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" data-rules="{{ $rules }}" data-label="{{ $label }}" @if($errors->has($name)) data-state="invalid" @endif
               placeholder="{{ $placeholder }}" @if($phone) inputmode="numeric" autocomplete="tel" @endif @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif maxlength="{{ $maxlength }}" class="field" aria-describedby="e-{{ $name }}">
    @endif
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @if ($phone)<p class="mt-1 text-xs font-medium text-emerald-600" data-phone-hint="{{ $name }}"></p>@endif
    <p id="e-{{ $name }}" class="err" data-error-for="{{ $name }}" role="alert" @unless($errors->has($name)) hidden @endunless>{{ $errors->first($name) }}</p>
</div>
