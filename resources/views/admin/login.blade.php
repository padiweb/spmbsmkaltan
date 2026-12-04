@extends('layouts.app')
@section('title', 'Login Admin')
@section('body')
<main class="grid min-h-screen place-items-center bg-slate-900 p-4">
    <form method="POST" action="{{ route('admin.login.submit') }}" class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-7 shadow-2xl">
        @csrf
        <div class="text-center"><img src="{{ asset('img/logosmk.png') }}" class="mx-auto h-14" alt=""><h1 class="mt-2 text-lg font-bold">Admin SPMB</h1></div>
        @error('username')<div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>@enderror
        <div><label class="label">Username</label><input name="username" value="{{ old('username') }}" class="field" autocomplete="username" required autofocus></div>
        <div><label class="label">Password</label><input name="password" type="password" class="field" autocomplete="current-password" required></div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="btn btn-primary w-full py-3">Masuk</button>
    </form>
</main>
@endsection
