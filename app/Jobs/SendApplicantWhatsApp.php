<?php

namespace App\Jobs;

use App\Models\Applicant;
use App\Services\WhatsApp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendApplicantWhatsApp implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $applicantId, public string $templateKey) {}

    public function handle(WhatsApp $wa): void
    {
        if (! WhatsApp::enabled() || ! ($a = Applicant::find($this->applicantId))) {
            return;
        }
        $r = $wa->send($a->phone, WhatsApp::render($this->templateKey, $a));
        if (! $r['ok']) {
            // Dijalankan setelah respons (tanpa worker); gagal kirim tidak boleh mengganggu pendaftar.
            \Illuminate\Support\Facades\Log::warning("WA ke pendaftar #{$a->id} gagal: ".$r['error']);
        }
    }
}
