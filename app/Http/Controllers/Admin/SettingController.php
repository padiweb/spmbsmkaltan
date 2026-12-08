<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\WhatsApp;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** key => aturan validasi. Hanya key ini yang boleh disimpan. */
    public const FIELDS = [
        'school_name' => 'required|string|max:100',
        'school_short' => 'nullable|string|max:40',
        'school_address' => 'nullable|string|max:300',
        'contact_phone' => 'nullable|string|max:30',
        'school_city' => 'nullable|string|max:60',
        'committee_head' => 'nullable|string|max:100',
        'proof_notes' => 'nullable|string|max:1200',
        'hero_title' => 'nullable|string|max:120',
        'hero_text' => 'nullable|string|max:500',
        'requirements' => 'nullable|string|max:1500',
        'steps' => 'nullable|string|max:1500',
        'payment_note' => 'nullable|string|max:300',
        'closing_note' => 'nullable|string|max:300',
        'jp_title' => 'nullable|string|max:150',
        'jp_text' => 'nullable|string|max:500',
        'alumni_work' => 'nullable|integer|min:0|max:100',
        'alumni_study' => 'nullable|integer|min:0|max:100',
        'alumni_business' => 'nullable|integer|min:0|max:100',
        'wa_notify_register' => 'nullable|string|max:1000',
        'wa_notify_submit' => 'nullable|string|max:1000',
        'wa_notify_verified' => 'nullable|string|max:1000',
    ];

    public function edit()
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $k) {
            $values[$k] = Setting::get($k);
        }

        return view('admin.settings', ['v' => $values, 'waReady' => (bool) config('services.fonnte.token'), 'waOn' => Setting::get('wa_enabled') === '1']);
    }

    public function update(Request $request)
    {
        $data = $request->validate(self::FIELDS);
        foreach ($data as $k => $v) {
            Setting::set($k, $v === null ? '' : (string) $v);
        }
        Setting::set('wa_enabled', $request->boolean('wa_enabled') ? '1' : '0');

        return back()->with('ok', 'Pengaturan disimpan.');
    }
}
