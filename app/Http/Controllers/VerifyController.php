<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

/**
 * Tujuan QR pada bukti pendaftaran:
 *  - Publik  : cek keaslian dokumen (data dibatasi, nama disamarkan).
 *  - Panitia : otomatis diarahkan ke halaman daftar ulang pendaftar tsb.
 */
class VerifyController extends Controller
{
    public function __invoke(string $token)
    {
        $a = Applicant::with(['academicYear', 'major', 'wave'])->where('verify_token', $token)->firstOrFail();

        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.checkin', ['kode' => $token]);
        }

        return view('verify', ['a' => $a, 'school' => Setting::get('school_name')]);
    }
}
