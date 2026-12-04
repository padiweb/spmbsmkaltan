<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Jobs\SendApplicantWhatsApp;
use App\Models\Applicant;
use App\Models\Major;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function show()
    {
        $a = Auth::guard('applicant')->user()->load('academicYear', 'major', 'wave');
        $year = $a->academicYear;

        return view('portal.show', [
            'a' => $a,
            'year' => $year,
            'majors' => Major::active()->get(),
            'currentWave' => $year->waveOn(),
        ]);
    }

    public function submit(Request $request)
    {
        $a = Auth::guard('applicant')->user();
        $year = $a->academicYear;

        if (! $a->isDraft()) {
            return redirect()->route('portal');
        }
        abort_unless($year->registration_open, 403, 'Pendaftaran sedang ditutup.');

        $request->merge(['parent_phone' => Phone::normalize($request->input('parent_phone'))]);
        $data = $request->validate([
            'birth_date' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'school_origin' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'major_id' => ['required', Rule::exists('majors', 'id')->where('is_active', true)],
            'parent_name' => ['required', 'string', 'max:120'],
            'parent_phone' => ['required', 'string'],
            'parent_job' => ['required', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'tiktok' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'selection' => ['required', Rule::in(['fiks', 'cadangan'])],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'diploma' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'parent_phone.required' => 'Nomor WhatsApp orang tua tidak valid.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'diploma.max' => 'Ukuran ijazah maksimal 5 MB.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'diploma.mimes' => 'Ijazah harus berformat JPG, PNG, WEBP, atau PDF.',
            'instagram.regex' => 'Format username tidak valid.',
            'tiktok.regex' => 'Format username tidak valid.',
        ]);

        // Gelombang ditentukan SERVER dari tanggal hari ini — bukan dari input pengguna.
        $wave = null;
        if ($data['selection'] === 'fiks') {
            $wave = $year->waveOn();
            if (! $wave) {
                throw ValidationException::withMessages(['selection' => 'Saat ini tidak ada gelombang yang dibuka untuk pendaftaran FIKS. Pilih CADANGAN atau tunggu gelombang berikutnya.']);
            }
        }

        $disk = Storage::disk('private');
        $dir = 'y'.$year->id;
        $photo = $disk->putFile($dir, $request->file('photo'));
        $diploma = $disk->putFile($dir, $request->file('diploma'));

        DB::transaction(function () use ($a, $data, $wave, $photo, $diploma) {
            $a->forceFill([
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'school_origin' => trim($data['school_origin']),
                'address' => trim($data['address']),
                'major_id' => $data['major_id'],
                'parent_name' => trim($data['parent_name']),
                'parent_phone' => $data['parent_phone'],
                'parent_job' => trim($data['parent_job']),
                'instagram' => $data['instagram'] ?? null,
                'tiktok' => $data['tiktok'] ?? null,
                'selection' => $data['selection'],
                'wave_id' => $wave?->id,
                'photo_path' => $photo,
                'diploma_path' => $diploma,
                'status' => Applicant::SUBMITTED,
                'submitted_at' => now(),
            ])->save();
        });

        SendApplicantWhatsApp::dispatch($a->id, 'wa_notify_submit')->afterResponse();

        return redirect()->route('portal')->with('ok', 'Pendaftaran berhasil dikirim.');
    }

    public function file(string $type)
    {
        $a = Auth::guard('applicant')->user();
        $path = $type === 'foto' ? $a->photo_path : $a->diploma_path;
        abort_unless($path && Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function proof()
    {
        $a = Auth::guard('applicant')->user()->load('academicYear', 'major', 'wave');
        abort_if($a->isDraft(), 404);

        return view('proof', ['a' => $a]);
    }
}
