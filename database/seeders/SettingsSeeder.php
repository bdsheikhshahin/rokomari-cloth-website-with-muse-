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
            'delivery_inside_dhaka' => '80',
            'delivery_outside_dhaka' => '150',
            'delivery_extra_after' => '6',
            'delivery_extra_per_item' => '10',
            'gtm_id' => '',
            'meta_pixel_id' => '',
            'meta_capi_token' => '',
            'meta_api_version' => 'v21.0',
            'meta_test_event_code' => '',
            'onesignal_app_id' => '',
            'onesignal_api_key' => '',
            'otp_enabled' => '0',
            'advance_auto_enabled' => '0',
            'home_heading' => 'লট শাড়ির রাজ্যে আপনাকে স্বাগতম।',
            'home_intro' => 'আপনার পছন্দ কিংবা দাম অনুযায়ী ক্যাটাগরি থেকে বেছে নিন আপনার পছন্দের শাড়ি। অর্ডার করতে শাড়ি পছন্দ করে ফর্ম ফিলাপ করুন কিংবা শাড়ির নম্বর গুলো এসএমএস বা ফোন করে জানিয়ে দিন।',
            'home_phone_text' => 'মোবাইল নম্বরঃ 01990758296 , 01783041131',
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
