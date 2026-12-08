<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Major;
use Illuminate\Http\Request;

class MajorController extends Controller
{
    private function data(Request $r, ?Major $old = null): array
    {
        $d = $r->validate([
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', ...\App\Support\ImageUpload::RULE],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $d['is_active'] = $r->boolean('is_active');
        $d['sort'] = $d['sort'] ?? 0;
        unset($d['image']);
        if ($r->hasFile('image')) {
            $d['image'] = \App\Support\ImageUpload::store($r->file('image'), 'jurusan');
            \App\Support\ImageUpload::delete($old?->image);
        }

        return $d;
    }

    public function index()
    {
        return view('admin.majors.index', ['majors' => Major::orderBy('sort')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.majors.form', ['major' => new Major(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Major::create($this->data($request));

        return redirect()->route('admin.majors.index')->with('ok', 'Jurusan ditambahkan.');
    }

    public function edit(Major $major)
    {
        return view('admin.majors.form', ['major' => $major]);
    }

    public function update(Request $request, Major $major)
    {
        $major->update($this->data($request, $major));

        return redirect()->route('admin.majors.index')->with('ok', 'Jurusan disimpan.');
    }

    public function destroy(Major $major)
    {
        \App\Support\ImageUpload::delete($major->image);
        $major->delete(); // pendaftar lama tetap ada (major_id → null)

        return back()->with('ok', 'Jurusan dihapus.');
    }
}
