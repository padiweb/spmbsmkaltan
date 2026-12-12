<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan situs (nama sekolah, kontak, teks beranda, dst) yang bisa diubah dari panel admin.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Nilai bawaan; dipakai sampai admin mengubahnya. */
    public const DEFAULTS = [
        'school_name' => 'SMK Alhikmah Tanon',
        'school_short' => 'SMK Altan',
        'school_address' => "Jl. Raya Tanon-Sukodono, Bedono, Pengkol, Tanon, Sragen, Jawa Tengah",
        'contact_phone' => '082242362853',
        'school_city' => 'Sragen',
        'committee_head' => '',
        'proof_notes' => "Bukti pendaftaran ini wajib dibawa saat penyerahan berkas dan daftar ulang.\nSerahkan Ijazah SD atau Akta Kelahiran asli beserta fotokopi KK ke panitia.\nPendaftaran dinyatakan sah setelah berkas diverifikasi oleh panitia SPMB.\nPindai kode QR untuk memeriksa keaslian dokumen ini.",
        'hero_title' => 'Wujudkan Masa Depan Gemilang',
        'hero_text' => 'Bergabunglah dengan SMK Alhikmah Tanon dan raih peluang karir internasional di Jepang, bekerja di perusahaan nasional, melanjutkan kuliah, atau membangun usaha sendiri.',
        'requirements' => "Mengisi formulir pendaftaran online\nUpload pas foto & Ijazah SD/MI atau SKL SMP/MTs\nMenyerahkan Ijazah SD atau Akta Kelahiran asli ke sekolah saat verifikasi",
        'steps' => "Buat akun & login\nIsi biodata lengkap\nUpload berkas\nCetak bukti & tunggu verifikasi\nSerahkan ijazah SD atau akta kelahiran asli ke sekolah",
        'payment_note' => 'Pembayaran dilakukan ketika sudah masuk semester pertama dan dapat dicicil.',
        'closing_note' => 'Pendaftaran dapat ditutup sewaktu-waktu apabila kuota terpenuhi.',
        'jp_title' => 'Program Bahasa Jepang — Lulus Siap Kerja di Jepang',
        'jp_text' => 'Belajar bahasa Jepang intensif, budaya kerja, dan disiapkan untuk sertifikasi JLPT serta magang industri Jepang.',
        'alumni_work' => '85',
        'alumni_study' => '10',
        'alumni_business' => '5',
        'wa_enabled' => '1',
        'wa_notify_register' => "Halo {nama},\n\nAkun pendaftaran {sekolah} berhasil dibuat, tetapi pendaftaran BELUM selesai.\nNo. Pendaftaran: {no_daftar}\nUsername: {telepon}\n\nSilakan login di {url} lalu lengkapi formulir dan klik Kirim agar pendaftaran Anda tercatat.",
        'wa_notify_submit' => "Terima kasih {nama},\nData pendaftaran Anda telah kami terima.\nNo. Pendaftaran: {no_daftar}\nStatus: *{seleksi}*\nJalur: *{gelombang}*\n\nMohon segera menyerahkan ijazah SD atau akta kelahiran asli ke {sekolah} untuk verifikasi.",
        'wa_notify_verified' => "Selamat {nama}, pendaftaran Anda (No. {no_daftar}) di {sekolah} telah *DIVERIFIKASI*. Silakan cetak bukti pendaftaran di {url}.",
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = static::allCached();

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    public static function allCached(): array
    {
        return Cache::remember('settings.all', 3600, fn () => static::query()->pluck('value', 'key')->all());
    }

    /** Teks multi-baris menjadi array baris yang tidak kosong. */
    public static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) static::get($key))), 'strlen'));
    }
}
