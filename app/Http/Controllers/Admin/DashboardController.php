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

        $byMajor = $year ? $q()->leftJoin('majors', 'majors.id', '=', 'applicants.major_id')
            ->where('applicants.status', '!=', Applicant::DRAFT)
            ->select(DB::raw("coalesce(majors.name, 'Belum memilih') as label"), DB::raw('count(*) as total'))
            ->groupBy('label')->orderByDesc('total')->get() : collect();

        $byWave = $year ? $q()->leftJoin('waves', 'waves.id', '=', 'applicants.wave_id')
            ->where('applicants.status', '!=', Applicant::DRAFT)
            ->select(DB::raw("coalesce(waves.name, 'Cadangan / belum ada') as label"), DB::raw('count(*) as total'))
            ->groupBy('label')->orderByDesc('total')->get() : collect();

        return view('admin.dashboard', [
            'years' => $years,
            'year' => $year,
            'total' => $year ? $q()->count() : 0,
            'draft' => $year ? $q()->where('applicants.status', 'draft')->count() : 0,
            'submitted' => $year ? $q()->where('applicants.status', 'submitted')->count() : 0,
            'verified' => $year ? $q()->where('applicants.status', 'verified')->count() : 0,
            'fiks' => $year ? $q()->where('selection', 'fiks')->count() : 0,
            'cadangan' => $year ? $q()->where('selection', 'cadangan')->count() : 0,
            'byMajor' => $byMajor,
            'byWave' => $byWave,
            'latest' => $year ? $q()->with('major')->latest()->limit(8)->get() : collect(),
        ]);
    }
}
