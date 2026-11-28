<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    use GuardsTables;

    /** All settings keys handled on this page (BUILD_SPEC § settings). */
    public const KEYS = [
        'reservation_minutes', 'delivery_inside_dhaka', 'delivery_outside_dhaka',
        'delivery_extra_after', 'delivery_extra_per_item',
        'gtm_id', 'meta_pixel_id', 'meta_capi_token', 'meta_api_version', 'meta_test_event_code',
        'onesignal_app_id', 'onesignal_api_key',
        'otp_enabled', 'advance_auto_enabled',
        'home_heading', 'home_intro', 'home_phone_text',
        'messenger_url', 'whatsapp_number',
        'help_enabled', 'help_order_video', 'help_product_video', 'help_product_text',
    ];

    public function index()
    {
        $notice = $this->missingTablesNotice(['settings']);
        $defaults = [
            'reservation_minutes' => 10, 'delivery_inside_dhaka' => 80, 'delivery_outside_dhaka' => 150,
            'delivery_extra_after' => 6, 'delivery_extra_per_item' => 10,
            'meta_api_version' => 'v21.0', 'otp_enabled' => 0, 'advance_auto_enabled' => 0, 'help_enabled' => 1,
        ];
        $settings = [];
        foreach (self::KEYS as $key) {
            $settings[$key] = $this->setting($key, $defaults[$key] ?? '');
        }

        return view('admin.settings.index', compact('settings', 'notice'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'reservation_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'delivery_inside_dhaka' => ['nullable', 'numeric', 'min:0'],
            'delivery_outside_dhaka' => ['nullable', 'numeric', 'min:0'],
            'delivery_extra_after' => ['nullable', 'integer', 'min:0'],
            'delivery_extra_per_item' => ['nullable', 'numeric', 'min:0'],
            'gtm_id' => ['nullable', 'string', 'max:50'],
            'meta_pixel_id' => ['nullable', 'string', 'max:50'],
            'meta_capi_token' => ['nullable', 'string'],
            'meta_api_version' => ['nullable', 'string', 'max:20'],
            'meta_test_event_code' => ['nullable', 'string', 'max:100'],
            'onesignal_app_id' => ['nullable', 'string', 'max:100'],
            'onesignal_api_key' => ['nullable', 'string'],
            'home_heading' => ['nullable', 'string', 'max:255'],
            'home_intro' => ['nullable', 'string'],
            'home_phone_text' => ['nullable', 'string', 'max:255'],
            'messenger_url' => ['nullable', 'string', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'help_order_video' => ['nullable', 'string', 'max:255'],
            'help_product_video' => ['nullable', 'string', 'max:255'],
            'help_product_text' => ['nullable', 'string'],
        ]);

        $ok = true;
        foreach ($data as $key => $value) {
            $ok = $this->saveSetting($key, $value) && $ok;
        }
        // Checkboxes: absent from the request means OFF.
        foreach (['otp_enabled', 'advance_auto_enabled', 'help_enabled'] as $toggle) {
            $ok = $this->saveSetting($toggle, $request->boolean($toggle) ? 1 : 0) && $ok;
        }

        return back()->with(
            'status',
            $ok ? 'সেটিংস সংরক্ষিত হয়েছে।' : 'সেটিংস টেবিল এখনো তৈরি হয়নি — সংরক্ষণ করা যায়নি।'
        );
    }
}
