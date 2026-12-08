<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fasilitas sekolah yang tampil di beranda (foto bisa diunggah dari admin).
        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('description', 300)->nullable();
            $table->string('image')->nullable();          // path relatif di /public, mis. uploads/fasilitas/xxx.jpg
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Jendela pendaftaran otomatis (opsional) di atas saklar manual registration_open.
        Schema::table('academic_years', function (Blueprint $table) {
            $table->date('opens_on')->nullable()->after('registration_open');
            $table->date('closes_on')->nullable()->after('opens_on');
        });
    }

    public function down(): void
    {
        Schema::table('academic_years', fn (Blueprint $t) => $t->dropColumn(['opens_on', 'closes_on']));
        Schema::dropIfExists('facilities');
    }
};
