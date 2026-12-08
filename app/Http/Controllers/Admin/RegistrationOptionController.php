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
    private function rules(): array
    {
        return [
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

    private function clean(Request $r): array
    {
        $d = $r->validate($this->rules(), ['voucher_code.regex' => 'Kode voucher hanya huruf, angka, - dan _.']);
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

    public function store(Request $request, AcademicYear $year)
    {
        $data = $this->clean($request);
        $base = Str::slug($data['label']) ?: 'opsi';
        $code = $base;
        for ($i = 2; $year->options()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }
        $year->options()->create($data + ['code' => $code, 'sort' => $year->options()->count() + 1]);

        return back()->with('ok', 'Pilihan pendaftaran ditambahkan.');
    }

    public function update(Request $request, RegistrationOption $option)
    {
        $option->update($this->clean($request)); // code tidak berubah (dipakai data pendaftar)

        return back()->with('ok', 'Pilihan pendaftaran disimpan.');
    }

    public function destroy(RegistrationOption $option)
    {
        if (\App\Models\Applicant::where('registration_option_id', $option->id)->exists()) {
            return back()->withErrors(['year' => 'Pilihan ini sudah dipakai pendaftar. Nonaktifkan saja agar tidak tampil di formulir.']);
        }
        $option->delete();

        return back()->with('ok', 'Pilihan pendaftaran dihapus.');
    }
}
