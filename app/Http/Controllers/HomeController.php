<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\Scholarship;

class HomeController extends Controller
{
    public function __invoke()
    {
        $year = AcademicYear::active();
        $waves = $year?->waves ?? collect();

        return view('home', [
            'year' => $year,
            'waves' => $waves,
            'currentWave' => $year?->waveOn(),
            'majors' => Major::active()->get(),
            'facilities' => \App\Models\Facility::active()->get(),
            'scholarships' => Scholarship::active()->get(),
        ]);
    }
}
