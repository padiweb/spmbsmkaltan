<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\ImageUpload;
use Illuminate\Http\Request;

class FacilityController extends Controller
{
    private function data(Request $r, ?Facility $f = null): array
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'image' => [$f?->image ? 'nullable' : 'required', ...ImageUpload::RULE],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['image.required' => 'Foto fasilitas wajib diunggah.']);
        $d['is_active'] = $r->boolean('is_active');
        $d['sort'] = $d['sort'] ?? 0;
        unset($d['image']);
        if ($r->hasFile('image')) {
            $d['image'] = ImageUpload::store($r->file('image'), 'fasilitas');
            ImageUpload::delete($f?->image);
        }

        return $d;
    }

    public function index()
    {
        return view('admin.facilities.index', ['items' => Facility::orderBy('sort')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.facilities.form', ['item' => new Facility(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Facility::create($this->data($request));

        return redirect()->route('admin.facilities.index')->with('ok', 'Fasilitas ditambahkan.');
    }

    public function edit(Facility $facility)
    {
        return view('admin.facilities.form', ['item' => $facility]);
    }

    public function update(Request $request, Facility $facility)
    {
        $facility->update($this->data($request, $facility));

        return redirect()->route('admin.facilities.index')->with('ok', 'Fasilitas disimpan.');
    }

    public function destroy(Facility $facility)
    {
        ImageUpload::delete($facility->image);
        $facility->delete();

        return back()->with('ok', 'Fasilitas dihapus.');
    }
}
