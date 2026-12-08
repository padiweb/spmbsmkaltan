<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Support\Phone;
use Illuminate\Http\Request;

/** Daftar ulang cepat: pindai QR (kamera HP / alat pemindai USB) atau ketik nomor pendaftaran. */
class CheckinController extends Controller
{
    public function index(Request $request)
    {
        $year = AcademicYear::active();
        $found = null;
        $searched = trim((string) $request->query('kode'));

        if ($searched !== '') {
            $found = $this->find($searched);
            $found?->load('academicYear.options', 'major', 'wave');
        }

        return view('admin.checkin', [
            'year' => $year,
            'searched' => $searched,
            'a' => $found,
            'recent' => Applicant::with('major')->where('academic_year_id', $year?->id)->whereNotNull('reenrolled_at')->latest('reenrolled_at')->limit(8)->get(),
            'count' => $year ? Applicant::where('academic_year_id', $year->id)->whereNotNull('reenrolled_at')->count() : 0,
            'eligible' => $year ? Applicant::where('academic_year_id', $year->id)->where('status', '!=', Applicant::DRAFT)->count() : 0,
        ]);
    }

    /** Menerima isi QR (URL penuh / token), nomor pendaftaran (2027-0001), atau nomor WhatsApp. */
    private function find(string $input): ?Applicant
    {
        if (preg_match('~/v/([A-Za-z0-9]{32})~', $input, $m) || preg_match('/^[A-Za-z0-9]{32}$/', $input, $m)) {
            return Applicant::where('verify_token', $m[1] ?? $m[0])->first();
        }
        if (preg_match('/^\d{4}-\d{4}$/', $input)) {
            return Applicant::where('registration_no', $input)->first();
        }
        $phone = Phone::normalize($input);

        return $phone ? Applicant::where('phone', $phone)->latest('id')->first() : null;
    }
}
