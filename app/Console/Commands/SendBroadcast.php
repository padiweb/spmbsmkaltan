<?php

namespace App\Console\Commands;

use App\Models\Broadcast;
use App\Models\BroadcastMessage;
use App\Services\WhatsApp;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Dijadwalkan tiap menit. Mengirim beberapa pesan per putaran dengan jeda acak
 * dan hanya di jam wajar supaya nomor pengirim tidak diblokir WhatsApp.
 */
#[Signature('spmb:send-broadcast {--max=3} {--min-delay=8} {--max-delay=15} {--from=7} {--until=21}')]
#[Description('Kirim antrean siaran WhatsApp secara bertahap')]
class SendBroadcast extends Command
{
    public function handle(WhatsApp $wa): int
    {
        $hour = (int) now()->format('G');
        if ($hour < (int) $this->option('from') || $hour >= (int) $this->option('until')) {
            return self::SUCCESS;
        }
        if (! WhatsApp::enabled()) {
            $this->warn('WhatsApp belum aktif (FONNTE_TOKEN / pengaturan).');

            return self::SUCCESS;
        }

        $items = BroadcastMessage::query()
            ->where('status', 'pending')->where('attempts', '<', 3)
            ->whereHas('broadcast', fn ($q) => $q->where('status', 'running'))
            ->orderBy('id')->limit((int) $this->option('max'))->get();

        foreach ($items as $i => $m) {
            $m->increment('attempts');
            $r = $wa->send($m->phone, $m->message);
            if ($r['ok']) {
                $m->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
            } else {
                $m->update(['status' => $m->attempts >= 3 ? 'failed' : 'pending', 'error' => mb_substr((string) $r['error'], 0, 250)]);
            }
            $this->line(($r['ok'] ? 'OK    ' : 'GAGAL ').$m->phone);

            $this->finishIfDone($m->broadcast_id);
            if ($i < $items->count() - 1) {
                sleep(random_int((int) $this->option('min-delay'), (int) $this->option('max-delay')));
            }
        }

        return self::SUCCESS;
    }

    private function finishIfDone(int $broadcastId): void
    {
        $left = BroadcastMessage::where('broadcast_id', $broadcastId)->where('status', 'pending')->exists();
        if (! $left) {
            Broadcast::where('id', $broadcastId)->update(['status' => 'done']);
        }
    }
}
