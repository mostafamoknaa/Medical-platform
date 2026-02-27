<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Get all public settings (e.g., support contact info).
     */
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return response()->json([
            'settings' => $settings,
            'support_whatsapp' => $settings['support_whatsapp'] ?? '05xxxxxxx',
            'support_phone' => $settings['support_phone'] ?? '9200xxxxx',
            'support_email' => $settings['support_email'] ?? 'support@esnad.com',
        ]);
    }
}
