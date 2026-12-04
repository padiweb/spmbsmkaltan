<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Scholarship;
use Illuminate\Http\Request;

class ScholarshipController extends Controller
{
    private function data(Request $r): array
    {
        $d = $r->validate([
            'title' => ['required', 'string', 'max:120'],
            'highlight' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'benefits' => ['nullable', 'string', 'max:1500'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $d['is_active'] = $r->boolean('is_active');
        $d['sort'] = $d['sort'] ?? 0;

        return $d;
    }

    public function index()
    {
        return view('admin.scholarships.index', ['items' => Scholarship::orderBy('sort')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.scholarships.form', ['item' => new Scholarship(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Scholarship::create($this->data($request));

        return redirect()->route('admin.scholarships.index')->with('ok', 'Beasiswa ditambahkan.');
    }

    public function edit(Scholarship $scholarship)
    {
        return view('admin.scholarships.form', ['item' => $scholarship]);
    }

    public function update(Request $request, Scholarship $scholarship)
    {
        $scholarship->update($this->data($request));

        return redirect()->route('admin.scholarships.index')->with('ok', 'Beasiswa disimpan.');
    }

    public function destroy(Scholarship $scholarship)
    {
        $scholarship->delete();

        return back()->with('ok', 'Beasiswa dihapus.');
    }
}
