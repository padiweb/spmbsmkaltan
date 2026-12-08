<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendApplicantWhatsApp;
use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginForm()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('portal.login', ['year' => AcademicYear::active()]);
    }

    public function registerForm()
    {
        $year = AcademicYear::active();

        return view('portal.register', ['year' => $year, 'open' => (bool) $year?->acceptsRegistration()]);
    }

    public function register(Request $request)
    {
        $year = AcademicYear::active();
        abort_unless($year && $year->acceptsRegistration(), 403, 'Pendaftaran sedang ditutup.');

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

        return redirect()->route('portal')->with('ok', 'Akun berhasil dibuat, tetapi pendaftaran BELUM selesai. Langkah terakhir: lengkapi formulir di bawah lalu klik "Simpan & Kirim Pendaftaran".');
    }

    /**
     * Satu form untuk semua: calon siswa (nomor WhatsApp) dan panitia/admin (username).
     * Pesan galat sengaja seragam agar tidak membocorkan akun mana yang ada.
     */
    public function login(Request $request)
    {
        $request->validate(['login' => 'required|string|max:60', 'password' => 'required|string']);
        $id = trim($request->input('login'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');
        $key = 'login:'.strtolower($id).'|'.$request->ip();
        $fail = 'Nomor WhatsApp / username atau password salah.';

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }

        // 1) Pengelola (admin / panitia) — dikenali dari username.
        if (User::where('username', $id)->exists()) {
            if (Auth::guard('web')->attempt(['username' => $id, 'password' => $password, 'is_active' => true], $remember)) {
                RateLimiter::clear($key);
                $request->session()->regenerate();

                return redirect()->intended(route('admin.dashboard'));
            }
            RateLimiter::hit($key, 600);
            throw ValidationException::withMessages(['login' => $fail]);
        }

        // 2) Calon siswa — nomor WhatsApp pada tahun ajaran aktif.
        $phone = Phone::normalize($id);
        $year = AcademicYear::active();
        $applicant = null;
        if ($phone) {
            $applicant = $year ? Applicant::where('academic_year_id', $year->id)->where('phone', $phone)->first() : null;
            // Setelah pergantian tahun ajaran, siswa tahun sebelumnya tetap bisa masuk (cetak bukti, daftar ulang).
            $applicant ??= Applicant::where('phone', $phone)->orderByDesc('academic_year_id')->first();
        }

        if (! $applicant || ! password_verify($password, $applicant->password)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['login' => $fail]);
        }

        RateLimiter::clear($key);
        Auth::guard('applicant')->login($applicant, $remember);
        $request->session()->regenerate();

        return redirect()->route('portal');
    }

    public function logout(Request $request)
    {
        Auth::guard('applicant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
