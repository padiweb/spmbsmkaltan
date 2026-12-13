<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    public function index()
    {
        $years = AcademicYear::withCount(['applicants', 'waves'])->orderByDesc('name')->get();
        $latest = $years->first();
        // Usulan nama tahun ajaran berikutnya, mis. 2026/2027 → 2027/2028
        $suggest = '';
        if ($latest && preg_match('/^(\d{4})\/(\d{4})$/', $latest->name, $m)) {
            $suggest = ($m[1] + 1).'/'.($m[2] + 1);
        }

        $active = $years->firstWhere('is_active', true);

        return view('admin.years.index', ['years' => $years, 'suggest' => $suggest, 'active' => $active]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'regex:/^\d{4}\/\d{4}$/', 'unique:academic_years,name'],
            'copy_from' => ['nullable', 'exists:academic_years,id'],
            'activate' => ['nullable', 'boolean'],
        ], ['name.regex' => 'Format harus seperti 2027/2028.', 'name.unique' => 'Tahun ajaran ini sudah ada.']);

        $year = DB::transaction(function () use ($data) {
            $year = AcademicYear::create(['name' => $data['name'], 'registration_open' => true]);
            if (! empty($data['copy_from'])) {
                $src = AcademicYear::findOrFail($data['copy_from']);
                $shift = (int) substr($year->name, 0, 4) - (int) substr($src->name, 0, 4);
                $year->copyWavesFrom($src, $shift);
                $year->copyOptionsFrom($src, $shift);
            }
            $year->seedDefaultOptions();
            if (! empty($data['activate'])) {
                $year->activate();
            }

            return $year;
        });

        return redirect()->route('admin.years.show', $year)->with('ok', 'Tahun ajaran dibuat. Periksa tanggal & biaya tiap gelombang.');
    }

    public function show(AcademicYear $year)
    {
        $year->load('waves', 'options');

        return view('admin.years.show', [
            'year' => $year,
            'scholarships' => \App\Models\Scholarship::orderBy('sort')->get(),
            'notices' => $this->waveNotices($year),
            'counts' => $year->applicants()->whereNotNull('wave_id')->selectRaw('wave_id, count(*) as n')->groupBy('wave_id')->pluck('n', 'wave_id'),
        ]);
    }

    public function options(AcademicYear $year)
    {
        $year->load('waves', 'options');

        return view('admin.years.options', [
            'year' => $year,
            'counts' => $year->applicants()->whereNotNull('registration_option_id')->selectRaw('registration_option_id, count(*) as n')->groupBy('registration_option_id')->pluck('n', 'registration_option_id'),
        ]);
    }

    public function update(Request $request, AcademicYear $year)
    {
        $data = $request->validate([
            'opens_on' => ['nullable', 'date'],
            'closes_on' => ['nullable', 'date', 'after_or_equal:opens_on'],
        ], ['closes_on.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.']);
        $year->update([
            'registration_open' => $request->boolean('registration_open'),
            'opens_on' => $data['opens_on'] ?? null,
            'closes_on' => $data['closes_on'] ?? null,
        ]);

        return back()->with('ok', match ($year->registrationStatus()) {
            'open' => 'Pendaftaran DIBUKA untuk umum.',
            'scheduled' => 'Pendaftaran dijadwalkan dibuka '.$year->opens_on->translatedFormat('j F Y').'.',
            'ended' => 'Pendaftaran sudah DITUTUP (lewat tanggal tutup).',
            default => 'Pendaftaran DITUTUP (saklar manual mati).',
        });
    }

    /** Peringatan jadwal gelombang: tumpang tindih, celah, dan hari ini tidak tercakup. */
    private function waveNotices(AcademicYear $year): array
    {
        $w = $year->waves->sortBy('starts_on')->values();
        $notes = [];
        foreach ($w as $i => $cur) {
            $next = $w[$i + 1] ?? null;
            if (! $next) {
                continue;
            }
            if (! $cur->ends_on) {
                $notes[] = "{$cur->name} tidak punya tanggal berakhir, tetapi {$next->name} dimulai sesudahnya — isi tanggal berakhir {$cur->name}.";
            } elseif ($cur->ends_on->gte($next->starts_on)) {
                $notes[] = "{$cur->name} dan {$next->name} tumpang tindih tanggalnya.";
            } elseif ($cur->ends_on->copy()->addDay()->lt($next->starts_on)) {
                $notes[] = 'Ada celah tanpa gelombang antara '.$cur->ends_on->translatedFormat('j F').' dan '.$next->starts_on->translatedFormat('j F Y').' (pendaftar FIKS ditolak pada rentang itu).';
            }
        }
        if ($year->is_active && $year->acceptsRegistration() && $w->isNotEmpty() && ! $year->waveOn()) {
            $notes[] = 'Hari ini tidak ada gelombang yang berjalan, padahal pendaftaran dibuka. Periksa tanggal gelombang.';
        }

        return $notes;
    }

    public function activate(AcademicYear $year)
    {
        $year->activate();

        return back()->with('ok', "Tahun ajaran {$year->name} sekarang aktif di halaman publik.");
    }

    public function destroy(AcademicYear $year)
    {
        if ($year->applicants()->exists()) {
            return back()->withErrors(['year' => 'Tahun ajaran yang sudah memiliki pendaftar tidak dapat dihapus.']);
        }
        if ($year->is_active) {
            return back()->withErrors(['year' => 'Tahun ajaran aktif tidak dapat dihapus.']);
        }
        $year->delete();

        return redirect()->route('admin.years.index')->with('ok', 'Tahun ajaran dihapus.');
    }
}
