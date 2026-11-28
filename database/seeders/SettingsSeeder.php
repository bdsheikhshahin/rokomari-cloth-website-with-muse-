<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'reservation_minutes' => '10',
            'delivery_inside_dhaka' => '60',
            'delivery_outside_dhaka' => '120',
            'gtm_id' => '',
            'meta_pixel_id' => '',
            'meta_capi_token' => '',
            'meta_api_version' => 'v21.0',
            'meta_test_event_code' => '',
            'onesignal_app_id' => '',
            'onesignal_api_key' => '',
            'otp_enabled' => '0',
            'advance_auto_enabled' => '0',
            'home_heading' => 'Rokomari Cloth',
            'home_intro' => '',
            'home_phone_text' => '',
            'messenger_url' => '',
            'whatsapp_number' => '',
            'help_enabled' => '1',
            'help_order_video' => '',
            'help_product_video' => '',
            'help_product_text' => '',
            'sales_batch_started_at' => null,
            'sales_batch_history' => '[]',
        ];

        foreach ($defaults as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
