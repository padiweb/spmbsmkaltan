<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Applicant;
use App\Models\Broadcast;
use App\Models\BroadcastMessage;
use App\Services\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BroadcastController extends Controller
{
    public const TARGETS = [
        'all' => 'Semua pendaftar',
        'draft' => 'Belum melengkapi formulir',
        'submitted' => 'Menunggu verifikasi',
        'verified' => 'Sudah terverifikasi',
    ];

    public function index()
    {
        $broadcasts = Broadcast::latest('id')->limit(30)->get()->each(function ($b) {
            $c = $b->messages()->select('status', DB::raw('count(*) n'))->groupBy('status')->pluck('n', 'status');
            $b->sent = (int) ($c['sent'] ?? 0);
            $b->failed = (int) ($c['failed'] ?? 0);
            $b->pending = (int) ($c['pending'] ?? 0);
        });

        return view('admin.broadcasts', [
            'broadcasts' => $broadcasts,
            'year' => AcademicYear::active(),
            'targets' => self::TARGETS,
            'waReady' => WhatsApp::enabled(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'target' => ['required', Rule::in(array_keys(self::TARGETS))],
            'message' => ['required', 'string', 'max:1500'],
        ]);
        $year = AcademicYear::active();
        abort_unless($year, 422, 'Belum ada tahun ajaran.');

        $applicants = Applicant::where('academic_year_id', $year->id)
            ->when($data['target'] !== 'all', fn ($q) => $q->where('status', $data['target']))
            ->get(['id', 'name', 'phone', 'registration_no']);
        if ($applicants->isEmpty()) {
            return back()->withErrors(['target' => 'Tidak ada penerima untuk target ini.'])->withInput();
        }

        DB::transaction(function () use ($data, $applicants, $request) {
            $b = Broadcast::create([
                'title' => $data['title'], 'message' => $data['message'], 'total' => $applicants->count(),
                'status' => 'running', 'created_by' => $request->user()->id,
            ]);
            $now = now();
            foreach ($applicants->chunk(200) as $chunk) {
                BroadcastMessage::insert($chunk->map(fn ($a) => [
                    'broadcast_id' => $b->id, 'name' => $a->name, 'phone' => $a->phone, 'status' => 'pending', 'attempts' => 0,
                    'message' => strtr($data['message'], ['{nama}' => $a->name, '{no_daftar}' => $a->registration_no]),
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }
        });

        return redirect()->route('admin.broadcasts.index')->with('ok', "Siaran dijadwalkan untuk {$applicants->count()} penerima. Pesan dikirim bertahap otomatis.");
    }

    public function toggle(Broadcast $broadcast)
    {
        if ($broadcast->status !== 'done') {
            $broadcast->update(['status' => $broadcast->status === 'running' ? 'paused' : 'running']);
        }

        return back();
    }

    public function destroy(Broadcast $broadcast)
    {
        $broadcast->delete();

        return back()->with('ok', 'Siaran dihapus.');
    }
}
