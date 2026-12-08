<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Pilihan pendaftaran (mis. FIKS / CADANGAN / Voucher) — strategi diatur admin per tahun ajaran.
        Schema::create('registration_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);                         // disimpan di applicants.selection
            $table->string('label', 80);
            $table->string('description', 300)->nullable();
            // current | current_optional | first | none
            $table->string('wave_rule', 20)->default('none');
            $table->string('discount_type', 10)->default('none'); // none | amount | percent
            $table->unsignedInteger('discount_value')->default(0);
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->string('voucher_code', 40)->nullable();      // diisi = pendaftar wajib memasukkan kode
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['academic_year_id', 'code']);
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->string('verify_token', 40)->nullable()->unique();   // isi QR bukti pendaftaran
            $table->foreignId('registration_option_id')->nullable()->constrained('registration_options')->nullOnDelete();
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('discount_amount')->default(0);      // potongan (snapshot saat mendaftar)
            $table->string('discount_note')->nullable();
            $table->timestamp('reenrolled_at')->nullable();              // daftar ulang
            $table->foreignId('reenrolled_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Data lama: token untuk semua pendaftar + pilihan bawaan FIKS/CADANGAN tiap tahun ajaran.
        DB::table('applicants')->whereNull('verify_token')->orderBy('id')->each(
            fn ($a) => DB::table('applicants')->where('id', $a->id)->update(['verify_token' => Str::random(32)])
        );

        $now = now();
        foreach (DB::table('academic_years')->pluck('id') as $yearId) {
            DB::table('registration_options')->insert([
                ['academic_year_id' => $yearId, 'code' => 'fiks', 'label' => 'FIKS', 'description' => 'Yakin mendaftar — langsung masuk gelombang yang sedang berjalan.', 'wave_rule' => 'current', 'sort' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['academic_year_id' => $yearId, 'code' => 'cadangan', 'label' => 'CADANGAN', 'description' => 'Data tersimpan; gelombang ditetapkan panitia saat konfirmasi.', 'wave_rule' => 'none', 'sort' => 2, 'created_at' => $now, 'updated_at' => $now],
            ]);
            foreach (['fiks', 'cadangan'] as $code) {
                $optId = DB::table('registration_options')->where('academic_year_id', $yearId)->where('code', $code)->value('id');
                DB::table('applicants')->where('academic_year_id', $yearId)->where('selection', $code)->update(['registration_option_id' => $optId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reenrolled_by');
            $table->dropColumn('reenrolled_at');
            $table->dropColumn(['discount_note', 'discount_amount']);
            $table->dropConstrainedForeignId('scholarship_id');
            $table->dropConstrainedForeignId('registration_option_id');
            $table->dropUnique(['verify_token']);
            $table->dropColumn('verify_token');
        });
        Schema::dropIfExists('registration_options');
    }
};
