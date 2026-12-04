<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Models\Major;
use App\Models\User;
use App\Support\DefaultData;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpmbTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $year;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2027, 4, 10)); // Gelombang 2 pada template
        DefaultData::seedMasterData();
        $this->year = DefaultData::createYear(2027);
        Storage::fake('private');
    }

    private function applicant(array $o = []): Applicant
    {
        return Applicant::create($o + [
            'academic_year_id' => $this->year->id, 'registration_no' => Applicant::nextRegistrationNo($this->year),
            'name' => 'Budi', 'phone' => '6281234567890', 'password' => 'rahasia1',
        ]);
    }

    private function formData(array $o = []): array
    {
        return $o + [
            'birth_date' => '2012-05-01', 'gender' => 'Laki-laki', 'school_origin' => 'SMP 1', 'address' => 'Jl. Mawar',
            'major_id' => Major::first()->id, 'parent_name' => 'Ayah', 'parent_phone' => '081200000000', 'parent_job' => 'Tani',
            'selection' => 'fiks',
            'photo' => UploadedFile::fake()->image('foto.jpg'), 'diploma' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'),
        ];
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('6281234567890', Phone::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', Phone::normalize('+62 812 3456 7890'));
        $this->assertNull(Phone::normalize('abc'));
    }

    public function test_home_shows_dynamic_year_and_current_wave(): void
    {
        $this->get('/')->assertOk()->assertSee('2027/2028')->assertSee('Gelombang 2')->assertSee('Teknik Komputer dan Jaringan');
        $this->assertSame('Gelombang 2', $this->year->waveOn()->name);
    }

    public function test_no_wave_when_registration_closed_or_gap(): void
    {
        $this->year->update(['registration_open' => false]);
        $this->assertNull($this->year->fresh()->waveOn());
        $this->get('/buat-akun')->assertSee('ditutup');
    }

    public function test_register_logs_in_and_rejects_duplicates(): void
    {
        $payload = ['name' => 'Siti', 'phone' => '0812 3456 7890', 'phone_confirmation' => '081234567890', 'password' => 'abcdef'];
        $this->post('/buat-akun', $payload)->assertRedirect('/portal');
        $this->assertAuthenticated('applicant');
        $a = Applicant::first();
        $this->assertSame('6281234567890', $a->phone);
        $this->assertSame('2027-0001', $a->registration_no);
        $this->assertNotSame('abcdef', $a->password);

        auth('applicant')->logout();
        $this->post('/buat-akun', $payload)->assertSessionHasErrors('phone');
        $this->assertSame(1, Applicant::count());
    }

    public function test_login_generic_error_and_throttle(): void
    {
        $this->applicant();
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'salah'])->assertSessionHasErrors(['phone' => 'Nomor WhatsApp atau password salah.']);
        $this->post('/masuk', ['phone' => '089999999999', 'password' => 'salah'])->assertSessionHasErrors(['phone' => 'Nomor WhatsApp atau password salah.']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['phone' => '081234567890', 'password' => 'salah']);
        }
        // setelah dibatasi, bahkan password benar ditolak sementara
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'rahasia1'])->assertSessionHasErrors('phone');
        $this->assertGuest('applicant');
    }

    public function test_login_success(): void
    {
        $this->applicant();
        $this->post('/masuk', ['phone' => '081234567890', 'password' => 'rahasia1'])->assertRedirect('/portal');
        $this->assertAuthenticated('applicant');
    }

    public function test_submit_assigns_wave_from_server_date_and_stores_files_privately(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['wave_id' => 999, 'status' => 'verified']))->assertRedirect('/portal');

        $a->refresh();
        $this->assertSame('submitted', $a->status);              // input status diabaikan
        $this->assertSame('Gelombang 2', $a->wave->name);        // gelombang dari tanggal server
        Storage::disk('private')->assertExists($a->photo_path);
        Storage::disk('private')->assertExists($a->diploma_path);
        $this->assertSame('6281200000000', $a->parent_phone);
    }

    public function test_fiks_rejected_without_open_wave_but_cadangan_allowed(): void
    {
        $this->travelTo(now()->setDate(2027, 2, 10)->setYear(2028)); // di luar semua gelombang? Gel. 3 terbuka tanpa akhir
        $this->year->waves()->whereNull('ends_on')->update(['ends_on' => '2027-06-30']);
        $a = $this->applicant();

        $this->actingAs($a, 'applicant')->post('/portal', $this->formData())->assertSessionHasErrors('selection');
        $this->assertSame('draft', $a->fresh()->status);

        $this->post('/portal', $this->formData(['selection' => 'cadangan']))->assertRedirect('/portal');
        $a->refresh();
        $this->assertSame('cadangan', $a->selection);
        $this->assertNull($a->wave_id);
    }

    public function test_rejects_dangerous_upload(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['photo' => UploadedFile::fake()->create('x.php', 10, 'application/x-php')]))
            ->assertSessionHasErrors('photo');
        $this->assertSame('draft', $a->fresh()->status);
    }

    public function test_files_are_private_and_owner_only(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData());
        $a->refresh();

        $this->get('/portal/berkas/foto')->assertOk();
        $other = $this->applicant(['phone' => '6289999999999', 'name' => 'Lain']);
        // pendaftar lain hanya bisa melihat berkasnya sendiri (belum ada)
        $this->actingAs($other, 'applicant')->get('/portal/berkas/foto')->assertNotFound();
        // pendaftar tidak bisa membuka rute admin
        $this->get('/admin/pendaftar/'.$a->id.'/berkas/foto')->assertRedirect('/admin/login');
        $this->assertGuest('web');
    }

    public function test_admin_area_requires_login_and_roles(): void
    {
        $a = $this->applicant();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/pendaftar/'.$a->id)->assertRedirect('/admin/login');

        $staff = User::create(['name' => 'Panitia', 'username' => 'panitia', 'password' => 'Panitia123', 'role' => 'staff']);
        $this->actingAs($staff)->get('/admin/pendaftar')->assertOk();
        $this->get('/admin/tahun-ajaran')->assertForbidden();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->delete('/admin/pendaftar/'.$a->id)->assertForbidden();
    }

    public function test_admin_login_and_verify_flow(): void
    {
        User::create(['name' => 'Adm', 'username' => 'admin', 'password' => 'Admin12345', 'role' => 'admin']);
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/admin/login', ['username' => 'admin', 'password' => 'Admin12345'])->assertRedirect('/admin');

        $a = $this->applicant(['status' => 'submitted', 'selection' => 'fiks']);
        $this->post("/admin/pendaftar/{$a->id}/verifikasi")->assertRedirect();
        $this->assertSame('verified', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->verified_by);

        $this->post("/admin/pendaftar/{$a->id}/checklist", ['c' => ['kk' => '1', 'hack' => '1']]);
        $this->assertSame(['kk'], $a->fresh()->checklist);

        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->get("/admin/pendaftar/{$a->id}")->assertOk()->assertSee('Budi');
    }

    public function test_draft_cannot_be_verified(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']));
        $a = $this->applicant();
        $this->post("/admin/pendaftar/{$a->id}/verifikasi")->assertStatus(422);
    }

    public function test_csv_export_neutralizes_formulas(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']));
        $this->applicant(['name' => '=HYPERLINK("http://evil")']);
        $csv = $this->get('/admin/pendaftar/ekspor')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_new_academic_year_copies_and_shifts_waves(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']));
        $this->post('/admin/tahun-ajaran', ['name' => '2028/2029', 'copy_from' => $this->year->id, 'activate' => '1'])->assertRedirect();

        $new = AcademicYear::where('name', '2028/2029')->first();
        $this->assertTrue($new->is_active);
        $this->assertFalse($this->year->fresh()->is_active);
        $this->assertSame(4, $new->waves()->count());
        $this->assertSame('2028-04-01', $new->waves()->where('name', 'Gelombang 2')->first()->starts_on->toDateString());
        $this->assertSame(AcademicYear::active()->id, $new->id);
    }

    public function test_year_with_applicants_cannot_be_deleted(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']));
        $this->applicant();
        $old = AcademicYear::create(['name' => '2020/2021']);
        $this->delete('/admin/tahun-ajaran/'.$this->year->id)->assertSessionHasErrors('year');
        $this->delete('/admin/tahun-ajaran/'.$old->id)->assertRedirect();
        $this->assertNull(AcademicYear::find($old->id));
    }

    public function test_last_admin_cannot_be_removed(): void
    {
        $admin = User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']);
        $this->actingAs($admin)->put('/admin/pengguna/'.$admin->id, ['name' => 'A', 'username' => 'a1', 'role' => 'staff'])->assertSessionHasErrors('role');
        $this->delete('/admin/pengguna/'.$admin->id)->assertSessionHasErrors('user');
    }

    public function test_broadcast_queues_messages_and_replaces_variables(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'username' => 'a1', 'password' => 'Admin12345', 'role' => 'admin']));
        $this->applicant(['status' => 'submitted']);
        $this->post('/admin/siaran', ['title' => 'Tes', 'target' => 'submitted', 'message' => 'Halo {nama} ({no_daftar})'])->assertRedirect();
        $m = \App\Models\BroadcastMessage::first();
        $this->assertSame('Halo Budi (2027-0001)', $m->message);
        $this->assertSame('pending', $m->status);
    }

    public function test_security_headers_and_legacy_files_absent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/reset_admin.php')->assertNotFound();
    }

    public function test_installer_is_idempotent(): void
    {
        $this->artisan('spmb:install', ['--password' => 'Password123'])->assertSuccessful();
        $this->artisan('spmb:install', ['--password' => 'Lain12345'])->assertSuccessful();
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(1, AcademicYear::where('name', '2027/2028')->count());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Password123', User::first()->password));
    }
}
