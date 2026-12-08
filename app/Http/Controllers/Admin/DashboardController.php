<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Applicant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $year = $years->firstWhere('id', (int) $request->query('tahun')) ?? AcademicYear::active();
        $q = fn () => Applicant::query()->where('applicants.academic_year_id', $year?->id);

        $year?->load('options');
        $byMajor = $year ? $q()->leftJoin('majors', 'majors.id', '=', 'applicants.major_id')
            ->where('applicants.status', '!=', Applicant::DRAFT)
            ->select(DB::raw("coalesce(majors.name, 'Belum memilih') as label"), DB::raw('count(*) as total'))
            ->groupBy('label')->orderByDesc('total')->get() : collect();

        $byWave = $year ? $q()->leftJoin('waves', 'waves.id', '=', 'applicants.wave_id')
            ->where('applicants.status', '!=', Applicant::DRAFT)
            ->select(DB::raw("coalesce(waves.name, 'Cadangan / belum ada') as label"), DB::raw('count(*) as total'))
            ->groupBy('label')->orderByDesc('total')->get() : collect();

        // Pengingat pergantian tahun ajaran: tahun depan belum dibuat padahal gelombang sudah habis / sudah Oktober.
        $hint = null;
        if ($year && $year->is_active && preg_match('/^(\d{4})\//', $year->name, $m)) {
            $intake = (int) $m[1];
            $nextName = ($intake + 1).'/'.($intake + 2);
            $lastEnd = $year->waves()->whereNull('ends_on')->exists() ? null : $year->waves()->max('ends_on');
            $allEnded = $lastEnd && now()->startOfDay()->gt($lastEnd);
            $season = now()->gte(\Carbon\Carbon::create($intake, 10, 1));
            if (! AcademicYear::where('name', $nextName)->exists() && ($allEnded || $season)) {
                $hint = "Tahun ajaran {$nextName} belum dibuat. Buat di menu Tahun Ajaran & Gelombang — jadwal dan biaya bisa disalin dari tahun ini.";
            }
        }

        return view('admin.dashboard', [
            'hint' => $hint,
            'years' => $years,
            'year' => $year,
            'total' => $year ? $q()->count() : 0,
            'draft' => $year ? $q()->where('applicants.status', 'draft')->count() : 0,
            'submitted' => $year ? $q()->where('applicants.status', 'submitted')->count() : 0,
            'verified' => $year ? $q()->where('applicants.status', 'verified')->count() : 0,
            'bySelection' => $year ? $year->options->map(fn ($o) => (object) ['label' => $o->label, 'total' => $q()->where('registration_option_id', $o->id)->count()]) : collect(),
            'reenrolled' => $year ? $q()->whereNotNull('reenrolled_at')->count() : 0,
            'byMajor' => $byMajor,
            'byWave' => $byWave,
            'latest' => $year ? $q()->with('major')->latest()->limit(8)->get() : collect(),
        ]);
    }
}
