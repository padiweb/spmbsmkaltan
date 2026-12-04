<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Tahun ajaran: semua gelombang & pendaftar menempel di sini.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();            // contoh: 2027/2028
            $table->boolean('is_active')->default(false); // hanya satu yang aktif
            $table->boolean('registration_open')->default(true); // saklar tutup manual
            $table->timestamps();
        });

        Schema::create('waves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name');                      // Gelombang 1, Khusus, dst
            $table->string('badge')->nullable();         // teks kecil, mis. "BEST DEAL"
            $table->string('note')->nullable();          // mis. "Hemat hingga 1,3 Juta"
            $table->date('starts_on');
            $table->date('ends_on')->nullable();         // null = sampai ditutup
            $table->json('fees')->nullable();            // [{label, amount|null}] null = GRATIS
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();         // path relatif di /public
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('highlight')->nullable();     // mis. "Potongan 50%"
            $table->text('description')->nullable();
            $table->text('benefits')->nullable();        // satu manfaat per baris
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('registration_no')->unique();
            $table->string('name');
            $table->string('phone', 20);                 // format 62xxxxxxxx, juga username login
            $table->string('password');
            $table->rememberToken();

            $table->date('birth_date')->nullable();
            $table->string('gender', 12)->nullable();
            $table->string('school_origin')->nullable();
            $table->text('address')->nullable();
            $table->foreignId('major_id')->nullable()->constrained()->nullOnDelete();
            $table->string('parent_name')->nullable();
            $table->string('parent_phone', 20)->nullable();
            $table->string('parent_job')->nullable();
            $table->string('instagram')->nullable();
            $table->string('tiktok')->nullable();

            $table->string('photo_path')->nullable();    // disk privat
            $table->string('diploma_path')->nullable();

            $table->string('selection', 20)->nullable(); // fiks | cadangan
            $table->foreignId('wave_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft'); // draft | submitted | verified
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'phone']);
            $table->index(['academic_year_id', 'status']);
        });

        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('message');
            $table->string('status', 20)->default('running'); // running | paused | done
            $table->unsignedInteger('total')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('broadcast_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->text('message');
            $table->string('status', 20)->default('pending'); // pending | sent | failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'broadcast_id']);
        });
    }

    public function down(): void
    {
        foreach (['broadcast_messages', 'broadcasts', 'applicants', 'scholarships', 'majors', 'waves', 'academic_years', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
