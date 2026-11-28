<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Home hero text: the first seeds stored placeholder values
 * ('Rokomari Cloth' / empty intro / empty phone). The running site's
 * hero reads "লট শাড়ির রাজ্যে আপনাকে স্বাগতম।" + intro + phone numbers,
 * so update the stored values — but ONLY where they still hold the old
 * seed defaults, never overwriting text the admin has customised.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $updates = [
            'home_heading' => ['Rokomari Cloth', 'লট শাড়ির রাজ্যে আপনাকে স্বাগতম।'],
            'home_intro' => ['', 'আপনার পছন্দ কিংবা দাম অনুযায়ী ক্যাটাগরি থেকে বেছে নিন আপনার পছন্দের শাড়ি। অর্ডার করতে শাড়ি পছন্দ করে ফর্ম ফিলাপ করুন কিংবা শাড়ির নম্বর গুলো এসএমএস বা ফোন করে জানিয়ে দিন।'],
            'home_phone_text' => ['', 'মোবাইল নম্বরঃ 01990758296 , 01783041131'],
        ];

        foreach ($updates as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: hero text is content, not schema.
    }
};
