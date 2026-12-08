<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Setting;

/**
 * Status pendaftaran untuk ditampilkan di website utama sekolah.
 * Hanya informasi publik yang juga tampil di beranda SPMB.
 */
class StatusController extends Controller
{
    public function __invoke()
    {
        $year = AcademicYear::active();
        $current = $year?->waveOn();

        $payload = [
            'school' => Setting::get('school_name'),
            'year' => $year?->name,
            'registration_open' => (bool) $year?->acceptsRegistration(),
            'registration_status' => $year?->registrationStatus(),
            'opens_on' => $year?->opens_on?->toDateString(),
            'closes_on' => $year?->closes_on?->toDateString(),
            'current_wave' => $current ? $this->wave($current, true) : null,
            'waves' => ($year?->waves ?? collect())->map(fn ($w) => $this->wave($w, (bool) $year->acceptsRegistration()))->values(),
            'urls' => ['home' => route('home'), 'register' => route('register'), 'login' => route('login')],
        ];

        return response()->json($payload)->header('Cache-Control', 'public, max-age=300');
    }

    private function wave($w, bool $open): array
    {
        return [
            'name' => $w->name,
            'state' => $open ? $w->stateOn() : 'closed',
            'starts_on' => $w->starts_on->toDateString(),
            'ends_on' => $w->ends_on?->toDateString(),
            'period' => $w->periodLabel(),
            'total_fee' => $w->totalFee(),
            'badge' => $w->badge,
        ];
    }
}
