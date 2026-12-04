<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Wave;
use Illuminate\Http\Request;

class WaveController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'badge' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'fees' => ['nullable', 'array', 'max:30'],
            'fees.*.label' => ['nullable', 'string', 'max:80'],
            'fees.*.amount' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** Baris biaya dari form → [{label, amount}] ; nominal kosong = GRATIS. */
    private function fees(Request $r): array
    {
        return collect($r->input('fees', []))
            ->filter(fn ($f) => trim($f['label'] ?? '') !== '')
            ->map(function ($f) {
                $digits = preg_replace('/\D+/', '', (string) ($f['amount'] ?? ''));

                return ['label' => trim($f['label']), 'amount' => $digits === '' ? null : (int) $digits];
            })->values()->all();
    }

    public function store(Request $request, AcademicYear $year)
    {
        $data = $request->validate($this->rules());
        $data['fees'] = $this->fees($request);
        $data['sort'] = $year->waves()->count() + 1;
        $year->waves()->create($data);

        return back()->with('ok', 'Gelombang ditambahkan.');
    }

    public function update(Request $request, Wave $wave)
    {
        $data = $request->validate($this->rules());
        $data['fees'] = $this->fees($request);
        $wave->update($data);

        return back()->with('ok', 'Gelombang disimpan.');
    }

    public function destroy(Wave $wave)
    {
        $wave->delete();

        return back()->with('ok', 'Gelombang dihapus.');
    }
}
