<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Models\Major;
use App\Support\Phone;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('spmb:import-legacy {year : Nama tahun ajaran tujuan, mis. 2026/2027} {--uploads= : Folder uploads aplikasi lama} {--connection=legacy} {--dry-run}')]
#[Description('Pindahkan data pendaftar dari aplikasi PHP lama (tabel `pendaftar`) ke sistem baru')]
class ImportLegacy extends Command
{
    private const STATUS_SELECTION = ['Fiks' => 'fiks', 'Cadangan' => 'cadangan'];

    public function handle(): int
    {
        $year = AcademicYear::firstOrCreate(['name' => $this->argument('year')], ['registration_open' => false]);
        $conn = DB::connection($this->option('connection'));
        $uploads = $this->option('uploads') ? rtrim($this->option('uploads'), '/\\') : null;
        $dry = $this->option('dry-run');
        $majors = Major::all();
        $year->seedDefaultOptions();
        $options = $year->options()->pluck('id', 'code');
        $waves = $year->waves;

        [$ok, $skip, $missingFiles] = [0, 0, 0];

        foreach ($conn->table('pendaftar')->orderBy('id')->cursor() as $r) {
            $phone = Phone::normalize($r->no_wa ?: $r->nisn);
            if (! $phone || Applicant::where('academic_year_id', $year->id)->where('phone', $phone)->exists()) {
                $skip++;
                continue;
            }

            $hasForm = ! empty($r->file_foto);
            $major = $majors->first(fn ($m) => mb_strtolower($m->name) === mb_strtolower((string) $r->jurusan));
            $wave = $waves->first(fn ($w) => mb_strtolower($w->name) === mb_strtolower((string) ($r->gelombang ?? '')));
            $checks = array_keys(array_filter([
                'skl' => $r->chk_skl ?? 0, 'foto' => $r->chk_foto ?? 0, 'kk' => $r->chk_kk ?? 0,
                'akte' => $r->chk_akte ?? 0, 'copy_ijazah' => $r->chk_copy_ijazah ?? 0,
            ]));

            $files = [];
            foreach (['photo_path' => $r->file_foto ?? null, 'diploma_path' => $r->file_ijazah_sd ?? null] as $col => $name) {
                $files[$col] = null;
                if (! $name || ! $uploads) {
                    continue;
                }
                $src = $uploads.DIRECTORY_SEPARATOR.basename($name);
                if (! is_file($src)) {
                    $missingFiles++;
                    continue;
                }
                if (! $dry) {
                    $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
                    $dest = 'y'.$year->id.'/'.bin2hex(random_bytes(16)).'.'.preg_replace('/[^a-z0-9]/', '', $ext);
                    Storage::disk('private')->put($dest, file_get_contents($src));
                    $files[$col] = $dest;
                }
            }

            if (! $dry) {
                Applicant::create([
                    'academic_year_id' => $year->id,
                    'registration_no' => Applicant::nextRegistrationNo($year),
                    'name' => $r->nama_lengkap,
                    'phone' => $phone,
                    'password' => 'x', // diganti hash lama di bawah
                    'birth_date' => ($r->tgl_lahir ?? null) && $r->tgl_lahir !== '0000-00-00' ? $r->tgl_lahir : null,
                    'gender' => $r->jenis_kelamin ?: null,
                    'school_origin' => $r->asal_sekolah ?? null,
                    'address' => $r->alamat ?? null,
                    'major_id' => $major?->id,
                    'parent_name' => $r->nama_ortu ?? null,
                    'parent_phone' => Phone::normalize($r->no_wa_ortu ?? null),
                    'parent_job' => $r->pekerjaan_ortu ?? null,
                    'instagram' => $r->akun_ig ?: null,
                    'tiktok' => $r->akun_tiktok ?: null,
                    'selection' => self::STATUS_SELECTION[$r->status_seleksi ?? ''] ?? null,
                    'registration_option_id' => $options[self::STATUS_SELECTION[$r->status_seleksi ?? ''] ?? ''] ?? null,
                    'wave_id' => $wave?->id,
                    'status' => ($r->status ?? '') === 'Diverifikasi' ? Applicant::VERIFIED : ($hasForm ? Applicant::SUBMITTED : Applicant::DRAFT),
                    'submitted_at' => $hasForm ? ($r->tanggal_daftar ?? now()) : null,
                    'verified_at' => ($r->status ?? '') === 'Diverifikasi' ? now() : null,
                    'checklist' => $checks,
                ] + $files);

                // Pakai hash password lama apa adanya (bcrypt dari password_hash) agar siswa tetap bisa login.
                Applicant::where('academic_year_id', $year->id)->where('phone', $phone)
                    ->toBase()->update(['password' => $r->password]);
            }
            $ok++;
        }

        $this->info(($dry ? '[DRY-RUN] ' : '')."Diimpor: $ok, dilewati (duplikat/nomor tidak valid): $skip, berkas tidak ditemukan: $missingFiles");

        return self::SUCCESS;
    }
}
