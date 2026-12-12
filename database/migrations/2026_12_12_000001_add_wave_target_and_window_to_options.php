<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_options', function (Blueprint $table) {
            // Untuk aturan "gelombang tertentu": pilihan ini selalu masuk ke gelombang ini.
            $table->foreignId('wave_id')->nullable()->constrained('waves')->nullOnDelete();
            // Masa berlaku pilihan (mis. voucher hanya sampai tanggal tertentu). Kosong = mengikuti tahun ajaran.
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registration_options', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wave_id');
            $table->dropColumn(['opens_on', 'closes_on']);
        });
    }
};
