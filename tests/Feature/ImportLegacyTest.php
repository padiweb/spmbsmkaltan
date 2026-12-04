<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Support\DefaultData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportLegacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_old_schema_keeping_password_hash_and_files(): void
    {
        Storage::fake('private');
        DefaultData::seedMasterData();
        $year = DefaultData::createYear(2026);

        config(['database.connections.legacy_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        $old = Schema::connection('legacy_test');
        $old->create('pendaftar', function ($t) {
            $t->increments('id');
            foreach (['nisn', 'password', 'nama_lengkap', 'no_wa', 'status', 'tgl_lahir', 'jenis_kelamin', 'asal_sekolah', 'alamat', 'nama_ortu', 'no_wa_ortu', 'pekerjaan_ortu', 'akun_ig', 'akun_tiktok', 'jurusan', 'status_seleksi', 'gelombang', 'file_foto', 'file_ijazah_sd', 'tanggal_daftar'] as $c) {
                $t->string($c)->nullable();
            }
            foreach (['chk_skl', 'chk_foto', 'chk_kk', 'chk_akte', 'chk_copy_ijazah'] as $c) {
                $t->integer($c)->default(0);
            }
        });

        $dir = sys_get_temp_dir().'/legacy_up_'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/f.jpg', 'x');
        file_put_contents($dir.'/i.pdf', 'y');
        $hash = password_hash('1234', PASSWORD_DEFAULT);
        DB::connection('legacy_test')->table('pendaftar')->insert(
            ['nisn' => '081234567890', 'password' => $hash, 'nama_lengkap' => 'Lama Satu', 'no_wa' => '081234567890', 'status' => 'Diverifikasi',
                'tgl_lahir' => '2011-01-02', 'jenis_kelamin' => 'Perempuan', 'asal_sekolah' => 'SMP A', 'alamat' => 'X', 'nama_ortu' => 'O', 'no_wa_ortu' => '0811111111111',
                'pekerjaan_ortu' => 'Tani', 'jurusan' => 'Teknik Komputer dan Jaringan', 'status_seleksi' => 'Fiks', 'gelombang' => 'Gelombang 1',
                'file_foto' => 'f.jpg', 'file_ijazah_sd' => 'i.pdf', 'tanggal_daftar' => '2026-03-20 10:00:00', 'chk_kk' => 1]);
        DB::connection('legacy_test')->table('pendaftar')->insert(
            ['nisn' => '082222222222', 'password' => $hash, 'nama_lengkap' => 'Lama Dua', 'no_wa' => '082222222222', 'status' => 'Baru']);

        $this->artisan('spmb:import-legacy', ['year' => '2026/2027', '--uploads' => $dir, '--connection' => 'legacy_test'])->assertSuccessful();
        $this->artisan('spmb:import-legacy', ['year' => '2026/2027', '--uploads' => $dir, '--connection' => 'legacy_test'])->assertSuccessful(); // idempotent

        $this->assertSame(2, Applicant::count());
        $a = Applicant::where('phone', '6281234567890')->first();
        $this->assertTrue(Hash::check('1234', $a->password));      // siswa lama tetap bisa login
        $this->assertSame('verified', $a->status);
        $this->assertSame('Gelombang 1', $a->wave->name);
        $this->assertSame('fiks', $a->selection);
        $this->assertSame(['kk'], $a->checklist);
        Storage::disk('private')->assertExists($a->photo_path);
        $this->assertSame('draft', Applicant::where('phone', '6282222222222')->first()->status);
        $this->assertSame($year->id, $a->academic_year_id);
    }
}
