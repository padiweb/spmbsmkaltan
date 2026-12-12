@extends('layouts.admin')
@section('page', 'Tahun Ajaran')
@section('content')
@php $label = ['open' => ['Dibuka', 'bg-emerald-100 text-emerald-800'], 'scheduled' => ['Terjadwal', 'bg-amber-100 text-amber-800'], 'ended' => ['Berakhir', 'bg-slate-200 text-slate-700'], 'closed' => ['Ditutup', 'bg-red-100 text-red-700']]; @endphp
<div class="grid gap-5 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <div class="card overflow-x-auto !p-0">
            <table class="w-full">
                <thead class="bg-slate-50"><tr><th class="th">Tahun ajaran</th><th class="th">Gelombang</th><th class="th">Pendaftar</th><th class="th">Status</th><th class="th"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($years as $y)
                    @php [$t, $c] = $label[$y->registrationStatus()]; @endphp
                    <tr>
                        <td class="td font-bold">{{ $y->name }}</td><td class="td">{{ $y->waves_count }}</td><td class="td">{{ $y->applicants_count }}</td>
                        <td class="td">@if ($y->is_active)<span class="badge bg-brand-100 text-brand-800">Tampil di beranda</span>@endif <span class="badge {{ $c }}">{{ $t }}</span></td>
                        <td class="td text-right"><div class="flex flex-col items-stretch gap-1.5"><a href="{{ route('admin.years.show', $y) }}" class="btn btn-light !px-3 !py-1.5">Gelombang</a><a href="{{ route('admin.years.options', $y) }}" class="btn btn-light !px-3 !py-1.5">Pilihan</a></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 class="mb-3 font-bold">Alur pergantian tahun ajaran</h2>
            <ol class="space-y-3 text-sm text-slate-700">
                <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white">1</span><span><b>Buat tahun ajaran baru</b> (formulir di samping). Jadwal gelombang, biaya, dan pilihan pendaftaran (FIKS/CADANGAN/voucher) disalin dari tahun lalu, tanggalnya bergeser otomatis.</span></li>
                <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white">2</span><span><b>Buka “Gelombang”</b>: sesuaikan tanggal & biaya tiap gelombang dan atur tanggal buka/tutup pendaftaran. Lalu buka “Pilihan” untuk mengatur FIKS/CADANGAN/voucher masuk ke gelombang mana.</span></li>
                <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white">3</span><span><b>Jadikan aktif</b> saat siap diumumkan. Beranda langsung memakai tahun baru dan pendaftaran tahun sebelumnya otomatis ditutup.</span></li>
                <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-slate-300 text-white"><x-icon name="check" class="h-3.5 w-3.5" /></span><span>Data tahun lama <b>tidak dihapus</b>: tetap bisa dilihat di Pendaftar (filter tahun), dan siswa lama tetap bisa login untuk cetak bukti / daftar ulang. Jurusan, beasiswa, dan fasilitas berlaku lintas tahun.</span></li>
            </ol>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.years.store') }}" class="card h-fit space-y-3">
        @csrf
        <h2 class="font-bold">Buat tahun ajaran baru</h2>
        <p class="text-xs text-slate-500">Cukup ini setiap tahun. Setelah dibuat, Anda diarahkan ke halaman pengelolaan untuk menyesuaikan.</p>
        <div><label class="label">Nama</label><input name="name" value="{{ old('name', $suggest) }}" class="field" placeholder="2028/2029" required>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">Salin gelombang & pilihan dari</label><select name="copy_from" class="field"><option value="">— Mulai kosong —</option>@foreach ($years as $y)<option value="{{ $y->id }}" @selected($loop->first)>{{ $y->name }}</option>@endforeach</select></div>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="activate" value="1" class="mt-1"> <span>Langsung jadikan aktif <span class="block text-xs text-slate-500">Biarkan kosong bila masih menyiapkan; aktifkan nanti.</span></span></label>
        <button class="btn btn-primary w-full">Buat tahun ajaran</button>
    </form>
</div>
@endsection
