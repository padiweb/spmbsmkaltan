<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendApplicantWhatsApp;
use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Models\Major;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ApplicantController extends Controller
{
    private function filtered(Request $r): array
    {
        $years = AcademicYear::orderByDesc('name')->get();
        $year = $years->firstWhere('id', (int) $r->query('tahun')) ?? AcademicYear::active();

        $query = Applicant::query()->with(['major', 'wave'])
            ->where('academic_year_id', $year?->id)
            ->when($r->query('status'), fn (Builder $q, $v) => $q->where('status', $v))
            ->when($r->query('seleksi'), fn (Builder $q, $v) => $q->where('selection', $v))
            ->when($r->query('jurusan'), fn (Builder $q, $v) => $q->where('major_id', (int) $v))
            ->when($r->query('gelombang'), fn (Builder $q, $v) => $q->where('wave_id', (int) $v))
            ->when(trim((string) $r->query('q')), function (Builder $q, $v) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $v).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', '%'.preg_replace('/^0/', '62', $v).'%')
                    ->orWhere('registration_no', 'like', $like)->orWhere('school_origin', 'like', $like));
            })
            ->latest('id');

        return [$years, $year, $query];
    }

    public function index(Request $request)
    {
        [$years, $year, $query] = $this->filtered($request);

        return view('admin.applicants.index', [
            'years' => $years, 'year' => $year,
            'applicants' => $query->paginate(25)->withQueryString(),
            'majors' => Major::orderBy('name')->get(),
            'waves' => $year?->waves ?? collect(),
        ]);
    }

    public function export(Request $request)
    {
        [, $year, $query] = $this->filtered($request);
        $name = 'pendaftar-'.Str::slug($year?->name ?? 'semua').'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['No. Daftar', 'Nama', 'WhatsApp', 'Tgl Lahir', 'L/P', 'Asal Sekolah', 'Alamat', 'Jurusan', 'Orang Tua', 'WA Orang Tua', 'Pekerjaan Ortu', 'Seleksi', 'Gelombang', 'Status', 'Tgl Kirim']);
            $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v; // cegah formula injection di Excel
            $query->clone()->reorder('id')->chunk(200, function ($rows) use ($out, $safe) {
                foreach ($rows as $a) {
                    fputcsv($out, array_map($safe, [
                        $a->registration_no, $a->name, Phone::local($a->phone), $a->birth_date?->format('Y-m-d'),
                        $a->gender, $a->school_origin, $a->address, $a->major?->name, $a->parent_name,
                        Phone::local($a->parent_phone), $a->parent_job, $a->selectionLabel(), $a->wave?->name,
                        $a->statusLabel(), $a->submitted_at?->format('Y-m-d H:i'),
                    ]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Applicant $applicant)
    {
        $applicant->load('academicYear.waves', 'major', 'wave', 'verifier');

        return view('admin.applicants.show', ['a' => $applicant, 'majors' => Major::orderBy('name')->get()]);
    }

    public function update(Request $request, Applicant $applicant)
    {
        $data = $request->validate([
            'selection' => ['nullable', Rule::in(['fiks', 'cadangan'])],
            'wave_id' => ['nullable', Rule::exists('waves', 'id')->where('academic_year_id', $applicant->academic_year_id)],
            'major_id' => ['nullable', Rule::exists('majors', 'id')],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $applicant->update($data);

        return back()->with('ok', 'Data berhasil disimpan.');
    }

    public function verify(Request $request, Applicant $applicant)
    {
        abort_if($applicant->isDraft(), 422, 'Pendaftar belum melengkapi formulir.');
        $applicant->forceFill(['status' => Applicant::VERIFIED, 'verified_at' => now(), 'verified_by' => $request->user()->id])->save();
        SendApplicantWhatsApp::dispatch($applicant->id, 'wa_notify_verified')->afterResponse();

        return back()->with('ok', 'Pendaftar diverifikasi.');
    }

    public function unverify(Applicant $applicant)
    {
        $applicant->forceFill(['status' => Applicant::SUBMITTED, 'verified_at' => null, 'verified_by' => null])->save();

        return back()->with('ok', 'Verifikasi dibatalkan.');
    }

    public function checklist(Request $request, Applicant $applicant)
    {
        $checked = array_keys(array_filter(array_intersect_key($request->input('c', []), Applicant::CHECKLIST)));
        $applicant->update(['checklist' => $checked]);

        return back()->with('ok', 'Checklist berkas disimpan.');
    }

    public function resetPassword(Applicant $applicant)
    {
        $temp = Str::lower(Str::random(8));
        $applicant->update(['password' => $temp]);

        // Password sementara ditampilkan SEKALI ke admin, tidak disimpan dalam bentuk asli.
        return back()->with('ok', 'Password direset.')->with('temp_password', $temp);
    }

    public function file(Applicant $applicant, string $type)
    {
        $path = $type === 'foto' ? $applicant->photo_path : $applicant->diploma_path;
        abort_unless($path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function print(Applicant $applicant)
    {
        $applicant->load('academicYear', 'major', 'wave');

        return view('proof', ['a' => $applicant]);
    }

    public function destroy(Request $request, Applicant $applicant)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya administrator yang boleh menghapus pendaftar.');
        $applicant->deleteFiles();
        $applicant->delete();

        return redirect()->route('admin.applicants.index')->with('ok', 'Pendaftar dihapus.');
    }
}
