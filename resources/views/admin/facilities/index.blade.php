@extends('layouts.admin')
@section('page', 'Fasilitas')
@section('actions')<a href="{{ route('admin.facilities.create') }}" class="btn btn-primary">+ Tambah fasilitas</a>@endsection
@section('content')
<p class="mb-4 text-[13px] text-slate-500">Foto dan keterangan fasilitas tampil di beranda. Kosong = bagian fasilitas disembunyikan.</p>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($items as $f)
        <div class="card overflow-hidden !p-0">
            <img src="{{ asset($f->image) }}" alt="" class="h-36 w-full object-cover">
            <div class="p-3.5">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-sm font-bold">{{ $f->name }}</h3>
                    @unless ($f->is_active)<span class="badge bg-slate-200 text-slate-600">Disembunyikan</span>@endunless
                </div>
                <p class="mt-1 line-clamp-2 text-[13px] text-slate-500">{{ $f->description }}</p>
                <div class="mt-2 flex items-center gap-1 border-t border-slate-100 pt-2">
                    <a href="{{ route('admin.facilities.edit', $f) }}" class="act">Ubah</a>
                    <form method="POST" action="{{ route('admin.facilities.destroy', $f) }}" onsubmit="return confirm('Hapus fasilitas ini beserta fotonya?')">@csrf @method('DELETE')<button class="act act-danger">Hapus</button></form>
                </div>
            </div>
        </div>
    @empty
        <div class="card sm:col-span-2 lg:col-span-3 text-center text-sm text-slate-500">Belum ada fasilitas.</div>
    @endforelse
</div>
@endsection
