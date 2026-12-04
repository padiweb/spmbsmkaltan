@extends('layouts.admin')
@section('page', 'Pengaturan Situs')
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
    @csrf @method('PUT')
    @php
        $txt = fn ($k, $label, $type = 'input', $hint = null) => compact('k', 'label', 'type', 'hint');
        $groups = [
            'Identitas sekolah' => [$txt('school_name', 'Nama sekolah'), $txt('school_short', 'Nama singkat'), $txt('school_address', 'Alamat', 'area'), $txt('contact_phone', 'Nomor WhatsApp kontak')],
            'Beranda' => [$txt('hero_title', 'Judul utama'), $txt('hero_text', 'Teks pengantar', 'area'), $txt('closing_note', 'Catatan penutupan'), $txt('payment_note', 'Catatan pembayaran'),
                $txt('requirements', 'Syarat pendaftaran', 'area', 'Satu syarat per baris'), $txt('steps', 'Alur pendaftaran', 'area', 'Satu langkah per baris'),
                $txt('jp_title', 'Judul program Jepang'), $txt('jp_text', 'Deskripsi program Jepang', 'area')],
            'Statistik alumni (%)' => [$txt('alumni_work', 'Langsung bekerja', 'number'), $txt('alumni_study', 'Melanjutkan kuliah', 'number'), $txt('alumni_business', 'Berwirausaha', 'number')],
            'Template pesan WhatsApp otomatis' => [
                $txt('wa_notify_register', 'Setelah buat akun', 'area', 'Variabel: {nama} {sekolah} {no_daftar} {telepon} {url}'),
                $txt('wa_notify_submit', 'Setelah kirim formulir', 'area', 'Variabel: {nama} {sekolah} {no_daftar} {seleksi} {gelombang} {url}'),
                $txt('wa_notify_verified', 'Setelah diverifikasi', 'area', 'Variabel sama seperti di atas')],
        ];
    @endphp
    @foreach ($groups as $title => $fields)
        <div class="card space-y-4">
            <h2 class="font-bold">{{ $title }}</h2>
            @if ($title === 'Template pesan WhatsApp otomatis')
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="wa_enabled" value="1" @checked($waOn)> Aktifkan pengiriman WhatsApp otomatis</label>
                <p class="text-xs {{ $waReady ? 'text-emerald-700' : 'text-red-600' }}">{{ $waReady ? '✓ Token Fonnte terdeteksi di server (.env).' : '✗ FONNTE_TOKEN belum diisi di file .env — pesan tidak akan terkirim.' }}</p>
            @endif
            @foreach ($fields as $f)
                <div>
                    <label class="label">{{ $f['label'] }}</label>
                    @if ($f['type'] === 'area')<textarea name="{{ $f['k'] }}" rows="{{ in_array($f['k'], ['requirements', 'steps']) || str_starts_with($f['k'], 'wa_') ? 5 : 3 }}" class="field">{{ old($f['k'], $v[$f['k']]) }}</textarea>
                    @else<input type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" name="{{ $f['k'] }}" value="{{ old($f['k'], $v[$f['k']]) }}" class="field">@endif
                    @if ($f['hint'])<p class="mt-1 text-xs text-slate-500">{{ $f['hint'] }}</p>@endif
                    @error($f['k'])<p class="err">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    @endforeach
    <button class="btn btn-primary px-8">Simpan pengaturan</button>
</form>
@endsection
