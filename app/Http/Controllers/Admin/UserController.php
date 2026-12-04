<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'staff', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'alpha_dash:ascii', 'max:40', 'unique:users,username'],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        User::create($d + ['is_active' => true]);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'alpha_dash:ascii', 'max:40', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);
        $d['is_active'] = $request->boolean('is_active');

        // Jangan sampai sistem kehilangan administrator terakhir.
        $demoting = $user->isAdmin() && ($d['role'] !== 'admin' || ! $d['is_active']);
        if ($demoting && User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->doesntExist()) {
            return back()->withErrors(['role' => 'Harus tersisa minimal satu administrator aktif.'])->withInput();
        }

        if (empty($d['password'])) {
            unset($d['password']);
        }
        $user->update($d);

        return redirect()->route('admin.users.index')->with('ok', 'Pengguna disimpan.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }
        if ($user->isAdmin() && User::where('role', 'admin')->where('id', '!=', $user->id)->doesntExist()) {
            return back()->withErrors(['user' => 'Harus tersisa minimal satu administrator.']);
        }
        $user->delete();

        return back()->with('ok', 'Pengguna dihapus.');
    }
}
