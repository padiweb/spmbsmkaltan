<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Major;
use App\Models\Scholarship;
use Carbon\Carbon;

/** Data awal yang dipakai installer. Semuanya bisa diubah dari panel admin setelahnya. */
class DefaultData
{
    public static function seedMasterData(): void
    {
        if (Major::count() === 0) {
            foreach ([
                ['TKJ', 'Teknik Komputer dan Jaringan', 'Ahli IT & Networking', 'img/tkj.jpg'],
                ['TSM', 'Teknik Sepeda Motor', 'Mekanik & Wirausaha Otomotif', 'img/tsm.jpg'],
                ['DPB', 'Desain dan Produksi Busana', 'Fashion Designer & Entrepreneur', 'img/tb.jpg'],
            ] as $i => [$code, $name, $tag, $img]) {
                Major::create(['code' => $code, 'name' => $name, 'tagline' => $tag, 'image' => $img, 'sort' => $i + 1]);
            }
        }

        if (Scholarship::count() === 0) {
            foreach ([
                ['Beasiswa Prestasi', 'Potongan SPP per semester', 'Untuk siswa berprestasi akademik maupun non-akademik.', "Potongan biaya SPP setiap semester\nPengakuan dan penghargaan resmi\nMotivasi untuk terus berprestasi"],
                ['Beasiswa Keluarga', 'Satu keluarga dalam satu sekolah', 'Keringanan biaya untuk keluarga yang memiliki lebih dari satu anak bersekolah di sini.', "Potongan biaya untuk anak kedua dan seterusnya\nMeringankan beban keluarga"],
                ['Beasiswa Yatim / Piatu', 'Potongan 50%', 'Keringanan biaya pendidikan hingga 50% bagi siswa yatim atau piatu.', "Potongan 50% dari total biaya pendidikan\nDukungan sosial dan psikologis dari sekolah"],
                ['Beasiswa Yatim Piatu', 'Potongan 100% — Gratis', 'Beasiswa penuh bagi siswa yang kehilangan kedua orang tua.', "Pendidikan 100% gratis\nBimbingan dan pendampingan khusus"],
                ['Beasiswa PIP', 'Program Indonesia Pintar', 'Bantuan pendidikan pemerintah untuk siswa dari keluarga kurang mampu. Sekolah membantu proses pendaftaran dan pencairan.', "Bantuan dana pendidikan langsung dari pemerintah\nAsistensi lengkap dari tim sekolah"],
            ] as $i => [$t, $h, $d, $b]) {
                Scholarship::create(['title' => $t, 'highlight' => $h, 'description' => $d, 'benefits' => $b, 'sort' => $i + 1]);
            }
        }
    }

    /** Tahun masuk (S) untuk periode pendaftaran yang sedang berjalan: Okt–Des sudah masuk siklus tahun depan. */
    public static function intakeYear(?Carbon $now = null): int
    {
        $now ??= now();

        return $now->month >= 10 ? $now->year + 1 : $now->year;
    }

    public static function createYear(int $intake, bool $activate = true): AcademicYear
    {
        $name = $intake.'/'.($intake + 1);
        $year = AcademicYear::firstOrCreate(['name' => $name], ['registration_open' => true]);

        if ($year->waves()->count() === 0) {
            $fee = fn (int $daftarUlang) => [
                ['label' => 'Seragam (4 stel)', 'amount' => null],
                ['label' => 'Atribut sekolah', 'amount' => null],
                ['label' => 'MPLS', 'amount' => null],
                ['label' => 'Pendaftaran siswa baru', 'amount' => 100000],
                ['label' => 'Daftar ulang', 'amount' => $daftarUlang],
                ['label' => 'Almamater', 'amount' => 150000],
            ];
            $d = fn (int $y, int $m, int $day) => Carbon::create($y, $m, $day)->toDateString();
            foreach ([
                ['Gelombang Khusus', 'BEST DEAL', 'Biaya paling hemat', $d($intake - 1, 11, 1), $d($intake, 2, 28), 750000],
                ['Gelombang 1', null, null, $d($intake, 3, 1), $d($intake, 3, 31), 1250000],
                ['Gelombang 2', null, null, $d($intake, 4, 1), $d($intake, 5, 31), 1750000],
                ['Gelombang 3', null, null, $d($intake, 6, 1), null, 2250000],
            ] as $i => [$name, $badge, $note, $from, $to, $du]) {
                $year->waves()->create(['name' => $name, 'badge' => $badge, 'note' => $note, 'starts_on' => $from, 'ends_on' => $to, 'fees' => $fee($du), 'sort' => $i + 1]);
            }
        }
        $year->seedDefaultOptions();
        if ($activate) {
            $year->activate();
        }

        return $year;
    }
}
