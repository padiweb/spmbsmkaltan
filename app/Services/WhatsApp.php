<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman WhatsApp lewat Fonnte. Token HANYA dari .env (FONNTE_TOKEN),
 * tidak pernah disimpan di kode atau database.
 */
class WhatsApp
{
    public static function enabled(): bool
    {
        return (bool) config('services.fonnte.token') && Setting::get('wa_enabled') === '1';
    }

    /** @return array{ok: bool, error: ?string} */
    public function send(string $phone, string $message): array
    {
        $token = config('services.fonnte.token');
        if (! $token) {
            return ['ok' => false, 'error' => 'FONNTE_TOKEN belum diisi di .env'];
        }

        try {
            $res = Http::withHeaders(['Authorization' => $token])
                ->timeout(20)->asForm()
                ->post(config('services.fonnte.url'), [
                    'target' => $phone,
                    'message' => $message,
                    'countryCode' => '62',
                ]);
            $json = $res->json();
            if ($res->successful() && ($json['status'] ?? false) === true) {
                return ['ok' => true, 'error' => null];
            }

            return ['ok' => false, 'error' => (string) ($json['reason'] ?? 'HTTP '.$res->status())];
        } catch (\Throwable $e) {
            Log::warning('WA gagal: '.$e->getMessage());

            return ['ok' => false, 'error' => 'Koneksi ke Fonnte gagal'];
        }
    }

    /** Isi template pesan dengan data pendaftar. */
    public static function render(string $settingKey, Applicant $a): string
    {
        $a->loadMissing('wave');
        $map = [
            '{nama}' => $a->name,
            '{sekolah}' => Setting::get('school_name'),
            '{no_daftar}' => $a->registration_no,
            '{telepon}' => \App\Support\Phone::local($a->phone),
            '{seleksi}' => $a->selectionLabel(),
            '{gelombang}' => $a->wave?->name ?? '-',
            '{url}' => url('/'),
        ];

        return strtr((string) Setting::get($settingKey), $map);
    }
}
