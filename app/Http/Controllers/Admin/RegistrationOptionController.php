<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\RegistrationOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegistrationOptionController extends Controller
{
    private function rules(int $yearId): array
    {
        return [
            'wave_id' => ['nullable', Rule::exists('waves', 'id')->where('academic_year_id', $yearId)],
            'opens_on' => ['nullable', 'date'],
            'closes_on' => ['nullable', 'date', 'after_or_equal:opens_on'],
            'label' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'wave_rule' => ['required', Rule::in(array_keys(RegistrationOption::WAVE_RULES))],
            'discount_type' => ['required', Rule::in(array_keys(RegistrationOption::DISCOUNT_TYPES))],
            'discount_value' => ['nullable', 'string', 'max:12'],
            'scholarship_id' => ['nullable', 'exists:scholarships,id'],
            'voucher_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function clean(Request $r, int $yearId): array
    {
        $d = $r->validate($this->rules($yearId), ['voucher_code.regex' => 'Kode voucher hanya huruf, angka, - dan _.', 'closes_on.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.', 'wave_id.exists' => 'Gelombang tidak ditemukan di tahun ajaran ini.']);
        if ($d['wave_rule'] === 'specific' && empty($d['wave_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['wave_id' => 'Pilih gelombang tujuan untuk aturan "Gelombang tertentu".']);
        }
        $d['wave_id'] = $d['wave_rule'] === 'specific' ? $d['wave_id'] : null;
        $value = (int) preg_replace('/\D+/', '', (string) ($d['discount_value'] ?? ''));
        if ($d['discount_type'] === 'percent') {
            $value = min(100, $value);
        }
        $d['discount_value'] = $d['discount_type'] === 'none' ? 0 : $value;
        $d['is_active'] = $r->boolean('is_active');
        $d['voucher_code'] = filled($d['voucher_code'] ?? null) ? strtoupper(trim($d['voucher_code'])) : null;
        $d['description'] = $d['description'] ?? null;

        return $d;
    }

    private function formData(AcademicYear $year, RegistrationOption $option): array
    {
        $year->load('waves');

        return ['year' => $year, 'o' => $option, 'scholarships' => \App\Models\Scholarship::orderBy('sort')->get()];
    }

    public function create(AcademicYear $year)
    {
        return view('admin.options.form', $this->formData($year, new RegistrationOption));
    }

    public function edit(RegistrationOption $option)
    {
        return view('admin.options.form', $this->formData($option->academicYear, $option));
    }

    public function store(Request $request, AcademicYear $year)
    {
        $data = $this->clean($request, $year->id);
        $base = Str::slug($data['label']) ?: 'opsi';
        $code = $base;
        for ($i = 2; $year->options()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }
        $year->options()->create($data + ['code' => $code, 'sort' => $year->options()->count() + 1]);

        return redirect()->route('admin.years.options', $year)->with('ok', 'Pilihan pendaftaran ditambahkan.');
    }

    public function update(Request $request, RegistrationOption $option)
    {
        $option->update($this->clean($request, $option->academic_year_id)); // code tidak berubah (dipakai data pendaftar)

        return redirect()->route('admin.years.options', $option->academic_year_id)->with('ok', 'Pilihan pendaftaran disimpan.');
    }

    public function destroy(RegistrationOption $option)
    {
        if (\App\Models\Applicant::where('registration_option_id', $option->id)->exists()) {
            return redirect()->route('admin.years.options', $option->academic_year_id)->withErrors(['year' => 'Pilihan ini sudah dipakai pendaftar. Nonaktifkan saja agar tidak tampil di formulir.']);
        }
        $yearId = $option->academic_year_id;
        $option->delete();

        return redirect()->route('admin.years.options', $yearId)->with('ok', 'Pilihan pendaftaran dihapus.');
    }
}
