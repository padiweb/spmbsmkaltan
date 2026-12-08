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
        $a = Auth::guard('applicant')->user()->load('academicYear', 'major', 'wave', 'option', 'scholarship');
        $year = $a->academicYear;

        return view('portal.show', [
            'a' => $a,
            'year' => $year,
            'majors' => Major::active()->get(),
            'currentWave' => $year->waveOn(),
            'choices' => $a->isDraft() ? $this->choices($year) : collect(),
        ]);
    }

    /** Pilihan pendaftaran aktif + gelombang & biaya yang akan didapat pendaftar (dihitung server, hanya untuk tampilan). */
    private function choices($year)
    {
        return $year->options()->where('is_active', true)->with('scholarship')->get()->map(function ($o) {
            $wave = $o->resolveWave();

            return (object) [
                'o' => $o, 'wave' => $wave, 'blocked' => $o->requiresWave() && ! $wave,
                'discount' => $o->discountFor($wave),
                'fee' => $wave ? max(0, $wave->totalFee() - $o->discountFor($wave)) : null,
            ];
        });
    }

    public function submit(Request $request)
    {
        $a = Auth::guard('applicant')->user();
        $year = $a->academicYear;

        if (! $a->isDraft()) {
            return redirect()->route('portal');
        }
        abort_unless($year->acceptsRegistration(), 403, 'Pendaftaran sedang ditutup.');

        $options = $year->options()->where('is_active', true)->get()->keyBy('code');
        // Nomor orang tua opsional: kosong atau "-" = tidak diisi; selain itu harus nomor valid.
        $rawParentPhone = trim((string) $request->input('parent_phone'));
        $parentPhone = preg_match('/^[-–—]*$/u', $rawParentPhone) ? null : Phone::normalize($rawParentPhone);
        if ($rawParentPhone !== '' && ! preg_match('/^[-–—]*$/u', $rawParentPhone) && ! $parentPhone) {
            throw ValidationException::withMessages(['parent_phone' => 'Nomor WhatsApp orang tua tidak valid. Contoh: 081234567890, atau isi tanda - bila tidak ada.']);
        }
        $request->merge(['parent_phone' => $parentPhone]);
        $data = $request->validate([
            'birth_date' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'school_origin' => ['required', 'string', 'min:3', 'max:150'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'major_id' => ['required', Rule::exists('majors', 'id')->where('is_active', true)],
            'parent_name' => ['required', 'string', 'min:3', 'max:120'],
            'parent_phone' => ['nullable', 'string'],
            'parent_job' => ['nullable', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'tiktok' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'selection' => ['required', Rule::in($options->keys()->all())],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'diploma' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir tidak boleh hari ini atau masa depan.',
            'birth_date.after' => 'Tanggal lahir tidak masuk akal. Periksa tahunnya.',
            'gender.required' => 'Pilih jenis kelamin.',
            'school_origin.required' => 'Asal sekolah wajib diisi.',
            'school_origin.min' => 'Nama sekolah terlalu pendek.',
            'address.required' => 'Alamat wajib diisi.',
            'address.min' => 'Alamat terlalu singkat. Tulis jalan, RT/RW, desa, dan kecamatan.',
            'major_id.required' => 'Pilih jurusan yang diminati.',
            'major_id.exists' => 'Jurusan yang dipilih tidak tersedia.',
            'parent_name.required' => 'Nama orang tua/wali wajib diisi.',
            'parent_name.min' => 'Nama orang tua/wali terlalu pendek.',
            'selection.required' => 'Pilih salah satu pilihan pendaftaran.',
            'selection.in' => 'Pilihan pendaftaran tidak tersedia.',
            'photo.required' => 'Pas foto wajib diunggah.',
            'photo.max' => 'Ukuran pas foto maksimal 5 MB.',
            'photo.mimes' => 'Pas foto harus berformat JPG, PNG, atau WEBP.',
            'diploma.required' => 'Ijazah SD/MI atau SKL SMP/MTs wajib diunggah.',
            'diploma.max' => 'Ukuran berkas maksimal 5 MB.',
            'diploma.mimes' => 'Berkas harus berformat JPG, PNG, WEBP, atau PDF.',
            'instagram.regex' => 'Username tidak valid. Hanya huruf, angka, titik, dan garis bawah.',
            'tiktok.regex' => 'Username tidak valid. Hanya huruf, angka, titik, dan garis bawah.',
        ]);

        // Aturan gelombang & potongan dibaca dari pilihan yang diatur admin; tanggal ditentukan SERVER.
        $option = $options[$data['selection']];
        $option->setRelation('academicYear', $year);
        if ($option->needsVoucher() && ! hash_equals(strtoupper($option->voucher_code), strtoupper(trim((string) ($data['voucher_code'] ?? ''))))) {
            throw ValidationException::withMessages(['voucher_code' => 'Kode voucher salah atau belum diisi.']);
        }
        $wave = $option->resolveWave();
        if ($option->requiresWave() && ! $wave) {
            throw ValidationException::withMessages(['selection' => 'Saat ini belum ada gelombang yang dibuka untuk pilihan "'.$option->label.'". Pilih opsi lain atau tunggu gelombang berikutnya.']);
        }

        $disk = Storage::disk('private');
        $dir = 'y'.$year->id;
        $photo = $disk->putFile($dir, $request->file('photo'));
        $diploma = $disk->putFile($dir, $request->file('diploma'));

        DB::transaction(function () use ($a, $data, $option, $wave, $photo, $diploma) {
            $a->forceFill([
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'school_origin' => trim($data['school_origin']),
                'address' => trim($data['address']),
                'major_id' => $data['major_id'],
                'parent_name' => trim($data['parent_name']),
                'parent_phone' => $data['parent_phone'] ?? null,
                'parent_job' => filled($data['parent_job'] ?? null) ? trim($data['parent_job']) : null,
                'instagram' => $data['instagram'] ?? null,
                'tiktok' => $data['tiktok'] ?? null,
                'selection' => $option->code,
                'registration_option_id' => $option->id,
                'scholarship_id' => $option->scholarship_id,
                'discount_amount' => $option->discountFor($wave),
                'discount_note' => $option->discountLabel(),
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
        $a = Auth::guard('applicant')->user()->load('academicYear', 'major', 'wave', 'scholarship', 'option', 'verifier');
        abort_if($a->isDraft(), 404);

        return view('proof', ['a' => $a]);
    }
}
