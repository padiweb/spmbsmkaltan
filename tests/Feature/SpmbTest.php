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
            'birth_date' => '2012-05-01', 'gender' => 'Laki-laki', 'school_origin' => 'SMP 1', 'address' => 'Jl. Mawar No. 1, RT 01/RW 02, Tanon',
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
        $msg = 'Nomor WhatsApp / username atau password salah.';
        $this->post('/masuk', ['login' => '081234567890', 'password' => 'salah'])->assertSessionHasErrors(['login' => $msg]);
        $this->post('/masuk', ['login' => '089999999999', 'password' => 'salah'])->assertSessionHasErrors(['login' => $msg]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['login' => '081234567890', 'password' => 'salah']);
        }
        // setelah dibatasi, bahkan password benar ditolak sementara
        $this->post('/masuk', ['login' => '081234567890', 'password' => 'rahasia1'])->assertSessionHasErrors('login');
        $this->assertGuest('applicant');
    }

    public function test_login_success(): void
    {
        $this->applicant();
        $this->post('/masuk', ['login' => '081234567890', 'password' => 'rahasia1'])->assertRedirect('/portal');
        $this->assertAuthenticated('applicant');
    }

    public function test_submit_assigns_wave_from_server_date_and_stores_files_privately(): void
    {
        $this->option('fiks')->update(['wave_rule' => 'current']);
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
        $this->option('fiks')->update(['wave_rule' => 'current']);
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
        $this->get('/admin/pendaftar/'.$a->id.'/berkas/foto')->assertRedirect('/masuk');
        $this->assertGuest('web');
    }

    public function test_admin_area_requires_login_and_roles(): void
    {
        $a = $this->applicant();
        $this->get('/admin')->assertRedirect('/masuk');
        $this->get('/admin/pendaftar/'.$a->id)->assertRedirect('/masuk');

        $staff = User::create(['name' => 'Panitia', 'username' => 'panitia', 'password' => 'Panitia123', 'role' => 'staff']);
        $this->actingAs($staff)->get('/admin/pendaftar')->assertOk();
        $this->get('/admin/tahun-ajaran')->assertForbidden();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->delete('/admin/pendaftar/'.$a->id)->assertForbidden();
    }

    public function test_admin_login_and_verify_flow(): void
    {
        User::create(['name' => 'Adm', 'username' => 'admin', 'password' => 'Admin12345', 'role' => 'admin']);
        // satu form login untuk calon siswa & admin
        $this->post('/masuk', ['login' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('login');
        $this->assertGuest('web');
        $this->post('/masuk', ['login' => 'admin', 'password' => 'Admin12345'])->assertRedirect('/admin');
        $this->assertAuthenticated('web');
        $this->assertGuest('applicant');
        $this->get('/admin/login')->assertRedirect('/masuk');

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

    public function test_status_api_is_public_and_exposes_no_applicant_data(): void
    {
        $this->applicant(['name' => 'Rahasia Siswa']);

        $res = $this->getJson('/api/status')->assertOk()
            ->assertJsonPath('year', $this->year->name)
            ->assertJsonPath('registration_open', true)
            ->assertJsonStructure(['school', 'current_wave' => ['name', 'state', 'period', 'total_fee'], 'waves', 'urls' => ['register']]);

        $this->assertStringNotContainsString('Rahasia Siswa', $res->getContent());
        $this->assertStringNotContainsString('6281234567890', $res->getContent());
    }

    private function adminUser(): User
    {
        return User::create(['name' => 'Adm', 'username' => 'admin', 'password' => 'Admin12345', 'role' => 'admin']);
    }

    private function option(string $code): \App\Models\RegistrationOption
    {
        return $this->year->options()->where('code', $code)->firstOrFail();
    }

    public function test_default_options_seeded_and_copied_to_new_year(): void
    {
        $this->assertSame(['fiks', 'cadangan'], $this->year->options->pluck('code')->all());
        $this->option('cadangan')->update(['wave_rule' => 'first', 'discount_type' => 'percent', 'discount_value' => 10]);

        $this->actingAs($this->adminUser())->post('/admin/tahun-ajaran', ['name' => '2028/2029', 'copy_from' => $this->year->id])->assertRedirect();
        $new = \App\Models\AcademicYear::where('name', '2028/2029')->firstOrFail();
        $this->assertSame(['fiks', 'cadangan'], $new->options->pluck('code')->all());
        $this->assertSame('first', $new->options->firstWhere('code', 'cadangan')->wave_rule);
    }

    public function test_admin_configured_rule_cadangan_joins_first_wave_with_percent_discount(): void
    {
        $this->option('cadangan')->update(['wave_rule' => 'first', 'discount_type' => 'percent', 'discount_value' => 10]);
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['selection' => 'cadangan']))->assertRedirect('/portal');

        $a->refresh()->load('wave');
        $this->assertSame('Gelombang Khusus', $a->wave->name);
        $this->assertSame((int) round($a->wave->totalFee() * 0.10), $a->discount_amount);
        $this->assertSame($a->wave->totalFee() - $a->discount_amount, $a->feeAfterDiscount());
        $this->assertSame($this->option('cadangan')->id, $a->registration_option_id);
    }

    public function test_wave_rules_previous_specific_cheapest_and_default_fiks_vs_cadangan(): void
    {
        // bawaan: FIKS -> gelombang pertama (Khusus), CADANGAN -> gelombang saat mendaftar (Gelombang 2)
        $this->assertSame('Gelombang Khusus', $this->option('fiks')->resolveWave()->name);
        $current = $this->year->waveOn();
        $this->assertSame($current->id, $this->option('cadangan')->resolveWave()->id);

        $fiks = $this->option('fiks');
        $fiks->update(['wave_rule' => 'previous']);
        $before = $this->year->waves()->where('starts_on', '<', $current->starts_on)->reorder('starts_on', 'desc')->first();
        $this->assertSame($before->id, $fiks->fresh()->resolveWave()->id);

        $fiks->update(['wave_rule' => 'cheapest']);
        $min = $this->year->waves()->get()->min(fn ($w) => $w->totalFee());
        $this->assertSame($min, $fiks->fresh()->resolveWave()->totalFee());

        $target = $this->year->waves()->where('name', '!=', $current->name)->orderByDesc('starts_on')->first();
        $fiks->update(['wave_rule' => 'specific', 'wave_id' => $target->id]);
        $this->assertSame($target->id, $fiks->fresh()->resolveWave()->id);
    }

    public function test_fiks_gets_discount_in_current_wave_but_cadangan_does_not(): void
    {
        $this->option('fiks')->update(['wave_rule' => 'current', 'discount_type' => 'amount', 'discount_value' => 100000]);
        $this->option('cadangan')->update(['wave_rule' => 'current', 'discount_type' => 'none']);
        $a = $this->applicant();
        $b = $this->applicant(['phone' => '6281234567891']);
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['selection' => 'fiks']))->assertRedirect('/portal');
        $this->actingAs($b, 'applicant')->post('/portal', $this->formData(['selection' => 'cadangan']))->assertRedirect('/portal');
        $this->assertSame(100000, $a->fresh()->discount_amount);
        $this->assertSame(0, $b->fresh()->discount_amount);
        $this->assertSame($a->fresh()->wave_id, $b->fresh()->wave_id);
    }

    public function test_option_outside_its_validity_window_is_hidden_and_rejected(): void
    {
        $this->option('cadangan')->update(['closes_on' => now()->subDay()->toDateString()]);
        $this->actingAs($this->applicant(), 'applicant')->post('/portal', $this->formData(['selection' => 'cadangan']))->assertSessionHasErrors('selection');
        $this->option('cadangan')->update(['closes_on' => now()->addDay()->toDateString()]);
        $this->assertTrue($this->option('cadangan')->isAvailable());
    }

    public function test_wave_and_option_pages_list_first_then_detail(): void
    {
        $this->actingAs($this->adminUser());
        $wave = $this->year->waves()->first();
        $o = $this->option('fiks');
        $this->get("/admin/tahun-ajaran/{$this->year->id}")->assertOk()->assertSee($wave->name)->assertSee('Tambah gelombang');
        $this->get("/admin/tahun-ajaran/{$this->year->id}/pilihan")->assertOk()->assertSee('FIKS')->assertSee('Tambah pilihan');
        $this->get("/admin/tahun-ajaran/{$this->year->id}/gelombang/tambah")->assertOk();
        $this->get("/admin/gelombang/{$wave->id}/ubah")->assertOk()->assertSee($wave->name);
        $this->get("/admin/tahun-ajaran/{$this->year->id}/pilihan/tambah")->assertOk();
        $this->get("/admin/pilihan/{$o->id}/ubah")->assertOk()->assertSee('FIKS');
        $this->put("/admin/gelombang/{$wave->id}", ['name' => 'Gelombang Baru', 'starts_on' => $wave->starts_on->toDateString()])->assertRedirect("/admin/tahun-ajaran/{$this->year->id}");
        $this->delete("/admin/pilihan/{$this->option('cadangan')->id}")->assertRedirect("/admin/tahun-ajaran/{$this->year->id}/pilihan");
    }

    public function test_admin_specific_wave_rule_needs_a_wave_of_this_year(): void
    {
        $this->actingAs($this->adminUser());
        $base = ['label' => 'Jalur X', 'wave_rule' => 'specific', 'discount_type' => 'none', 'is_active' => '1'];
        $this->post("/admin/tahun-ajaran/{$this->year->id}/pilihan", $base)->assertSessionHasErrors('wave_id');
        $wave = $this->year->waves()->first();
        $this->post("/admin/tahun-ajaran/{$this->year->id}/pilihan", $base + ['wave_id' => $wave->id, 'opens_on' => '2027-01-01', 'closes_on' => '2027-02-01'])->assertSessionHasNoErrors();
        $this->assertSame($wave->id, $this->option('jalur-x')->wave_id);
    }

    public function test_voucher_option_requires_correct_code_and_gives_amount_discount(): void
    {
        $this->year->options()->create(['code' => 'alumni', 'label' => 'Voucher Alumni', 'wave_rule' => 'current', 'discount_type' => 'amount', 'discount_value' => 200000, 'voucher_code' => 'ALUMNI27', 'sort' => 3]);
        $a = $this->applicant();
        $this->actingAs($a, 'applicant');

        $this->post('/portal', $this->formData(['selection' => 'alumni', 'voucher_code' => 'salah']))->assertSessionHasErrors('voucher_code');
        $this->assertSame('draft', $a->fresh()->status);

        $this->post('/portal', $this->formData(['selection' => 'alumni', 'voucher_code' => ' alumni27 ']))->assertRedirect('/portal');
        $this->assertSame(200000, $a->fresh()->discount_amount);
    }

    public function test_inactive_or_unknown_option_is_rejected(): void
    {
        $this->option('cadangan')->update(['is_active' => false]);
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['selection' => 'cadangan']))->assertSessionHasErrors('selection');
        $this->post('/portal', $this->formData(['selection' => 'gratis-semua']))->assertSessionHasErrors('selection');
    }

    public function test_admin_can_manage_options(): void
    {
        $this->actingAs($this->adminUser());
        $this->post("/admin/tahun-ajaran/{$this->year->id}/pilihan", ['label' => 'Jalur Prestasi', 'wave_rule' => 'current_optional', 'discount_type' => 'amount', 'discount_value' => 'Rp 300.000', 'voucher_code' => 'abc-1', 'is_active' => '1'])->assertRedirect();
        $o = $this->option('jalur-prestasi');
        $this->assertSame(300000, $o->discount_value);
        $this->assertSame('ABC-1', $o->voucher_code);

        $this->put("/admin/pilihan/{$o->id}", ['label' => 'Jalur Prestasi', 'wave_rule' => 'none', 'discount_type' => 'none'])->assertRedirect();
        $this->assertFalse($o->fresh()->is_active);
        $this->assertSame(0, $o->fresh()->discount_value);

        $this->delete("/admin/pilihan/{$o->id}")->assertRedirect();
        $this->assertNull($this->year->options()->where('code', 'jalur-prestasi')->first());
    }

    public function test_proof_has_qr_and_official_layout_and_public_verify_masks_name(): void
    {
        $a = $this->applicant(['name' => 'Budi Santoso']);
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData())->assertRedirect('/portal');
        $a->refresh();

        $this->get('/portal/bukti')->assertOk()->assertSee('<svg', false)->assertSee('Bukti Pendaftaran Calon Peserta Didik Baru')->assertSee($a->registration_no);

        auth('applicant')->logout();
        $res = $this->get('/v/'.$a->verify_token)->assertOk()->assertSee('Budi S')->assertDontSee('Santoso');
        $this->assertStringNotContainsString('6281234567890', $res->getContent());
        $this->get('/v/'.str_repeat('x', 32))->assertNotFound();
    }

    public function test_scanning_qr_as_admin_goes_to_checkin_and_marks_reenrolled(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData());
        $a->refresh();
        auth('applicant')->logout();

        $this->actingAs($this->adminUser(), 'web');
        $this->get('/v/'.$a->verify_token)->assertRedirect('/admin/daftar-ulang?kode='.$a->verify_token);
        foreach ([$a->verifyUrl(), $a->verify_token, $a->registration_no, '081234567890'] as $code) {
            $this->get('/admin/daftar-ulang?kode='.urlencode($code))->assertOk()->assertSee('Tandai sudah daftar ulang');
        }
        $this->get('/admin/daftar-ulang?kode=2099-9999')->assertSee('tidak ditemukan');

        $this->post("/admin/pendaftar/{$a->id}/daftar-ulang")->assertRedirect();
        $this->assertNotNull($a->fresh()->reenrolled_at);
        $this->post("/admin/pendaftar/{$a->id}/daftar-ulang", ['undo' => 1]);
        $this->assertNull($a->fresh()->reenrolled_at);

        $draft = $this->applicant(['phone' => '6289999999999']);
        $this->post("/admin/pendaftar/{$draft->id}/daftar-ulang")->assertStatus(422);
    }

    public function test_form_page_renders_options_with_computed_wave_and_fee(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->get('/portal')->assertOk()
            ->assertSee('Masuk Gelombang 2')->assertSee('Ijazah SD/MI atau SKL SMP/MTs')->assertDontSee('Choose File');
    }

    public function test_parent_phone_and_job_are_optional_and_dash_is_accepted(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant');
        $this->post('/portal', $this->formData(['parent_phone' => '-', 'parent_job' => '']))->assertRedirect('/portal');
        $a->refresh();
        $this->assertNull($a->parent_phone);
        $this->assertNull($a->parent_job);

        $this->get('/portal/bukti')->assertOk();

        $b = $this->applicant(['phone' => '6289999999999']);
        $this->actingAs($b, 'applicant')->post('/portal', $this->formData(['parent_phone' => '', 'parent_job' => '-']))->assertRedirect('/portal');
        $this->assertNull($b->fresh()->parent_phone);
    }

    public function test_parent_phone_filled_must_still_be_valid(): void
    {
        $a = $this->applicant();
        $this->actingAs($a, 'applicant')->post('/portal', $this->formData(['parent_phone' => '12abc']))->assertSessionHasErrors('parent_phone');
        $this->assertSame('draft', $a->fresh()->status);
    }

    public function test_register_goes_straight_to_form_logged_in_with_incomplete_notice(): void
    {
        $this->post('/buat-akun', ['name' => 'Rina', 'phone' => '081355550000', 'phone_confirmation' => '081355550000', 'password' => 'abcdef'])
            ->assertRedirect('/portal');
        $this->assertAuthenticated('applicant');
        $this->get('/portal')->assertOk()->assertSee('belum selesai')->assertSee('Simpan &amp; Kirim Pendaftaran', false);
    }

    public function test_home_signup_button_points_to_register_not_login(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/buat-akun', $html);
        $this->assertStringNotContainsString('Login / Daftar', $html);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'username' => 'adm', 'password' => 'rahasia123', 'role' => 'admin']);
    }

    public function test_registration_window_controls_signup(): void
    {
        $this->year->update(['opens_on' => '2027-05-01', 'closes_on' => null]);
        $this->assertSame('scheduled', $this->year->fresh()->registrationStatus());
        $this->get('/buat-akun')->assertOk()->assertSee('dibuka mulai 1 Mei 2027');
        $this->post('/buat-akun', ['name' => 'Rina', 'phone' => '081355550000', 'phone_confirmation' => '081355550000', 'password' => 'abcdef'])->assertForbidden();

        $this->year->update(['opens_on' => '2027-03-01', 'closes_on' => '2027-04-09']);
        $this->assertSame('ended', $this->year->fresh()->registrationStatus());
        $this->get('/')->assertOk()->assertSee('sudah ditutup pada 9 April 2027');

        $this->year->update(['closes_on' => '2027-04-10']); // hari terakhir masih dibuka
        $this->assertTrue($this->year->fresh()->acceptsRegistration());
        $this->year->update(['registration_open' => false]);
        $this->assertSame('closed', $this->year->fresh()->registrationStatus());
    }

    public function test_admin_can_set_registration_window_and_validates_order(): void
    {
        $this->actingAs($this->admin(), 'web');
        $this->put('/admin/tahun-ajaran/'.$this->year->id, ['registration_open' => 1, 'opens_on' => '2027-03-01', 'closes_on' => '2027-02-01'])->assertSessionHasErrors('closes_on');
        $this->put('/admin/tahun-ajaran/'.$this->year->id, ['registration_open' => 1, 'opens_on' => '2027-03-01', 'closes_on' => '2027-06-30'])->assertSessionDoesntHaveErrors();
        $this->assertSame('2027-06-30', $this->year->fresh()->closes_on->toDateString());
    }

    public function test_activating_new_year_closes_previous_and_old_applicant_can_still_login(): void
    {
        $old = $this->applicant();
        $new = AcademicYear::create(['name' => '2028/2029', 'registration_open' => true]);
        $new->activate();

        $this->assertFalse($this->year->fresh()->registration_open);
        $this->assertFalse($this->year->fresh()->is_active);
        $this->assertSame($new->id, AcademicYear::active()->id);

        $this->post('/masuk', ['login' => '081234567890', 'password' => 'rahasia1'])->assertRedirect();
        $this->assertAuthenticatedAs($old->fresh(), 'applicant');
    }

    public function test_facility_crud_with_photo_upload(): void
    {
        $this->actingAs($this->admin(), 'web');
        $this->post('/admin/fasilitas', ['name' => 'Lab Komputer'])->assertSessionHasErrors('image');
        $this->post('/admin/fasilitas', ['name' => 'Lab Komputer', 'description' => '30 unit', 'is_active' => 1, 'image' => UploadedFile::fake()->image('lab.png', 800, 600)])
            ->assertRedirect('/admin/fasilitas');
        $f = \App\Models\Facility::firstOrFail();
        $this->assertFileExists(public_path($f->image));
        $this->get('/')->assertSee('Lab Komputer')->assertSee('Fasilitas Sekolah');

        $oldPath = $f->image;
        $this->put('/admin/fasilitas/'.$f->id, ['name' => 'Lab TKJ', 'image' => UploadedFile::fake()->image('b.jpg')])->assertRedirect();
        $this->assertFileDoesNotExist(public_path($oldPath));
        $f->refresh();
        $this->assertSame('Lab TKJ', $f->name);

        $path = $f->image;
        $this->delete('/admin/fasilitas/'.$f->id)->assertRedirect();
        $this->assertFileDoesNotExist(public_path($path));
        $this->get('/')->assertDontSee('Fasilitas Sekolah');
    }

    public function test_major_photo_upload_rejects_non_image(): void
    {
        $this->actingAs($this->admin(), 'web');
        $this->post('/admin/jurusan', ['code' => 'X', 'name' => 'Jurusan X', 'image' => UploadedFile::fake()->create('a.php', 5, 'text/plain')])->assertSessionHasErrors('image');
        $this->post('/admin/jurusan', ['code' => 'X', 'name' => 'Jurusan X', 'image' => UploadedFile::fake()->image('j.jpg')])->assertRedirect('/admin/jurusan');
        $m = Major::where('code', 'X')->firstOrFail();
        $this->assertStringStartsWith('uploads/jurusan/', $m->image);
        @unlink(public_path($m->image));
    }
}
