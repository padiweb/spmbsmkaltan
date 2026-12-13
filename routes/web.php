<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Portal;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/v/{token}', \App\Http\Controllers\VerifyController::class)->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:60,1')->name('verify');

// ── Pendaftar ─────────────────────────────────────────────
Route::middleware('guest:applicant')->group(function () {
    Route::get('/masuk', [Portal\AuthController::class, 'loginForm'])->name('login');
    Route::post('/masuk', [Portal\AuthController::class, 'login'])->name('login.submit');
    Route::get('/buat-akun', [Portal\AuthController::class, 'registerForm'])->name('register');
    Route::post('/buat-akun', [Portal\AuthController::class, 'register'])->middleware('throttle:8,1')->name('register.submit');
});

Route::middleware('auth:applicant')->prefix('portal')->group(function () {
    Route::get('/', [Portal\PortalController::class, 'show'])->name('portal');
    Route::post('/', [Portal\PortalController::class, 'submit'])->name('portal.submit');
    Route::get('/berkas/{type}', [Portal\PortalController::class, 'file'])->whereIn('type', ['foto', 'ijazah'])->name('portal.file');
    Route::get('/bukti', [Portal\PortalController::class, 'proof'])->name('portal.proof');
    Route::post('/keluar', [Portal\AuthController::class, 'logout'])->name('logout');
});

// ── Admin ─────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    // Login admin digabung dengan form login calon siswa (/masuk); alamat lama tetap berfungsi.
    Route::get('/login', fn () => redirect()->route('login'))->name('login');

    Route::middleware('auth:web')->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/akun', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('/akun', [Admin\AccountController::class, 'update'])->name('account.update');

        Route::get('/pendaftar', [Admin\ApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/pendaftar/ekspor', [Admin\ApplicantController::class, 'export'])->name('applicants.export');
        Route::get('/pendaftar/{applicant}', [Admin\ApplicantController::class, 'show'])->name('applicants.show');
        Route::put('/pendaftar/{applicant}', [Admin\ApplicantController::class, 'update'])->name('applicants.update');
        Route::post('/pendaftar/{applicant}/verifikasi', [Admin\ApplicantController::class, 'verify'])->name('applicants.verify');
        Route::post('/pendaftar/{applicant}/batal-verifikasi', [Admin\ApplicantController::class, 'unverify'])->name('applicants.unverify');
        Route::post('/pendaftar/{applicant}/daftar-ulang', [Admin\ApplicantController::class, 'reenroll'])->name('applicants.reenroll');
        Route::get('/daftar-ulang', [Admin\CheckinController::class, 'index'])->name('checkin');
        Route::post('/pendaftar/{applicant}/checklist', [Admin\ApplicantController::class, 'checklist'])->name('applicants.checklist');
        Route::post('/pendaftar/{applicant}/reset-password', [Admin\ApplicantController::class, 'resetPassword'])->name('applicants.reset');
        Route::get('/pendaftar/{applicant}/berkas/{type}', [Admin\ApplicantController::class, 'file'])->whereIn('type', ['foto', 'ijazah'])->name('applicants.file');
        Route::get('/pendaftar/{applicant}/cetak', [Admin\ApplicantController::class, 'print'])->name('applicants.print');
        Route::delete('/pendaftar/{applicant}', [Admin\ApplicantController::class, 'destroy'])->name('applicants.destroy');

        Route::get('/siaran', [Admin\BroadcastController::class, 'index'])->name('broadcasts.index');
        Route::post('/siaran', [Admin\BroadcastController::class, 'store'])->name('broadcasts.store');
        Route::post('/siaran/{broadcast}/jeda', [Admin\BroadcastController::class, 'toggle'])->name('broadcasts.toggle');
        Route::delete('/siaran/{broadcast}', [Admin\BroadcastController::class, 'destroy'])->name('broadcasts.destroy');

        // Data master & pengaturan: hanya administrator
        Route::middleware('admin')->group(function () {
            Route::get('/tahun-ajaran', [Admin\AcademicYearController::class, 'index'])->name('years.index');
            Route::post('/tahun-ajaran', [Admin\AcademicYearController::class, 'store'])->name('years.store');
            Route::get('/tahun-ajaran/{year}', [Admin\AcademicYearController::class, 'show'])->name('years.show');
            Route::get('/tahun-ajaran/{year}/pilihan', [Admin\AcademicYearController::class, 'options'])->name('years.options');
            Route::put('/tahun-ajaran/{year}', [Admin\AcademicYearController::class, 'update'])->name('years.update');
            Route::post('/tahun-ajaran/{year}/aktifkan', [Admin\AcademicYearController::class, 'activate'])->name('years.activate');
            Route::delete('/tahun-ajaran/{year}', [Admin\AcademicYearController::class, 'destroy'])->name('years.destroy');
            Route::get('/tahun-ajaran/{year}/gelombang/tambah', [Admin\WaveController::class, 'create'])->name('waves.create');
            Route::get('/gelombang/{wave}/ubah', [Admin\WaveController::class, 'edit'])->name('waves.edit');
            Route::post('/tahun-ajaran/{year}/gelombang', [Admin\WaveController::class, 'store'])->name('waves.store');
            Route::put('/gelombang/{wave}', [Admin\WaveController::class, 'update'])->name('waves.update');
            Route::delete('/gelombang/{wave}', [Admin\WaveController::class, 'destroy'])->name('waves.destroy');
            Route::get('/tahun-ajaran/{year}/pilihan/tambah', [Admin\RegistrationOptionController::class, 'create'])->name('options.create');
            Route::get('/pilihan/{option}/ubah', [Admin\RegistrationOptionController::class, 'edit'])->name('options.edit');
            Route::post('/tahun-ajaran/{year}/pilihan', [Admin\RegistrationOptionController::class, 'store'])->name('options.store');
            Route::put('/pilihan/{option}', [Admin\RegistrationOptionController::class, 'update'])->name('options.update');
            Route::delete('/pilihan/{option}', [Admin\RegistrationOptionController::class, 'destroy'])->name('options.destroy');

            Route::resource('jurusan', Admin\MajorController::class)->parameters(['jurusan' => 'major'])->except('show')->names('majors');
            Route::resource('fasilitas', Admin\FacilityController::class)->parameters(['fasilitas' => 'facility'])->except('show')->names('facilities');
            Route::resource('beasiswa', Admin\ScholarshipController::class)->parameters(['beasiswa' => 'scholarship'])->except('show')->names('scholarships');

            Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings');
            Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');

            Route::resource('pengguna', Admin\UserController::class)->parameters(['pengguna' => 'user'])->except('show')->names('users');
        });
    });
});
