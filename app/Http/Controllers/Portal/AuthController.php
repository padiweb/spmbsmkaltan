<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendApplicantWhatsApp;
use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('portal.login', ['year' => AcademicYear::active()]);
    }

    public function registerForm()
    {
        $year = AcademicYear::active();

        return view('portal.register', ['year' => $year, 'open' => (bool) $year?->registration_open]);
    }

    public function register(Request $request)
    {
        $year = AcademicYear::active();
        abort_unless($year && $year->registration_open, 403, 'Pendaftaran sedang ditutup.');

        $request->merge([
            'phone' => Phone::normalize($request->input('phone')),
            'phone_confirmation' => Phone::normalize($request->input('phone_confirmation')),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'confirmed'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'phone.required' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'phone.confirmed' => 'Konfirmasi nomor WhatsApp tidak sama.',
        ]);

        if (Applicant::where('academic_year_id', $year->id)->where('phone', $data['phone'])->exists()) {
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp ini sudah terdaftar. Silakan login.']);
        }

        $applicant = Applicant::create([
            'academic_year_id' => $year->id,
            'registration_no' => Applicant::nextRegistrationNo($year),
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'status' => Applicant::DRAFT,
        ]);

        SendApplicantWhatsApp::dispatch($applicant->id, 'wa_notify_register')->afterResponse();

        Auth::guard('applicant')->login($applicant);
        $request->session()->regenerate();

        return redirect()->route('portal')->with('ok', 'Akun berhasil dibuat. Silakan lengkapi formulir pendaftaran.');
    }

    public function login(Request $request)
    {
        $request->validate(['phone' => 'required|string', 'password' => 'required|string']);
        $phone = Phone::normalize($request->input('phone'));
        $key = 'login:'.($phone ?? 'x').'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['phone' => "Terlalu banyak percobaan. Coba lagi dalam {$s} detik."]);
        }

        $year = AcademicYear::active();
        $applicant = $phone && $year
            ? Applicant::where('academic_year_id', $year->id)->where('phone', $phone)->first()
            : null;

        // Pesan sama untuk "nomor tidak ada" & "password salah" (tidak membocorkan akun mana yang ada).
        if (! $applicant || ! password_verify($request->input('password'), $applicant->password)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['phone' => 'Nomor WhatsApp atau password salah.']);
        }

        RateLimiter::clear($key);
        Auth::guard('applicant')->login($applicant);
        $request->session()->regenerate();

        return redirect()->intended(route('portal'));
    }

    public function logout(Request $request)
    {
        Auth::guard('applicant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
