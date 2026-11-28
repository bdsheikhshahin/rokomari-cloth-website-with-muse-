@extends('admin.layout')
@section('title', 'সেটিংস')

@section('content')
<h2>সেটিংস</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<form method="POST" action="{{ route('admin.settings.update') }}">@csrf

<div class="card">
  <h3>অর্ডার ও ডেলিভারি</h3>
  <div class="row">
    <div><label>রিজার্ভেশন সময় (মিনিট, ৫–১৪৪০)</label><input type="number" min="5" max="1440" name="reservation_minutes" value="{{ $settings['reservation_minutes'] }}"></div>
    <div><label>ডেলিভারি চার্জ — ঢাকার ভিতরে (৳)</label><input type="number" step="0.01" min="0" name="delivery_inside_dhaka" value="{{ $settings['delivery_inside_dhaka'] }}"></div>
    <div><label>ডেলিভারি চার্জ — ঢাকার বাইরে (৳)</label><input type="number" step="0.01" min="0" name="delivery_outside_dhaka" value="{{ $settings['delivery_outside_dhaka'] }}"></div>
    <div><label>অতিরিক্ত চার্জ শুরু হয় (টি শাড়ির পর)</label><input type="number" min="0" name="delivery_extra_after" value="{{ $settings['delivery_extra_after'] }}"></div>
    <div><label>অতিরিক্ত প্রতিটি শাড়ির চার্জ (৳)</label><input type="number" step="0.01" min="0" name="delivery_extra_per_item" value="{{ $settings['delivery_extra_per_item'] }}"></div>
  </div>
</div>

<div class="card">
  <h3>ট্র্যাকিং (GTM / Meta / OneSignal)</h3>
  <div class="row">
    <div><label>GTM Container ID (যেমন GTM-XXXXXXX)</label><input type="text" name="gtm_id" value="{{ $settings['gtm_id'] }}"></div>
    <div><label>Meta Pixel ID</label><input type="text" name="meta_pixel_id" value="{{ $settings['meta_pixel_id'] }}"></div>
    <div><label>Meta API Version</label><input type="text" name="meta_api_version" value="{{ $settings['meta_api_version'] }}"></div>
  </div>
  <label>Meta CAPI Access Token</label><input type="text" name="meta_capi_token" value="{{ $settings['meta_capi_token'] }}" autocomplete="off">
  <label>Meta Test Event Code</label><input type="text" name="meta_test_event_code" value="{{ $settings['meta_test_event_code'] }}">
  <div class="row">
    <div><label>OneSignal App ID</label><input type="text" name="onesignal_app_id" value="{{ $settings['onesignal_app_id'] }}"></div>
    <div><label>OneSignal API Key</label><input type="text" name="onesignal_api_key" value="{{ $settings['onesignal_api_key'] }}" autocomplete="off"></div>
  </div>
</div>

<div class="card">
  <h3>ভবিষ্যতের ফিচার — ডিফল্টভাবে বন্ধ</h3>
  <div class="alert warn"><strong>সতর্কতা:</strong> নিচের দুটি অপশন ডিফল্টভাবে <strong>বন্ধ</strong> থাকে। চালু করলে কাস্টমারের অর্ডার প্রক্রিয়ায় অতিরিক্ত ধাপ (OTP / অগ্রিম পেমেন্ট যাচাই) যোগ হবে এবং SMS বা পেমেন্ট গেটওয়ের খরচ/সেটআপ লাগতে পারে। নিশ্চিত না হলে বন্ধই রাখুন।</div>
  <label><input type="checkbox" name="otp_enabled" value="1" style="width:auto" {{ $settings['otp_enabled'] ? 'checked' : '' }}> ফোন OTP চালু করুন (আপাতত দরকার নেই — বন্ধ রাখাই ভালো)</label>
  <label><input type="checkbox" name="advance_auto_enabled" value="1" style="width:auto" {{ $settings['advance_auto_enabled'] ? 'checked' : '' }}> অগ্রিম পেমেন্ট অটো যাচাই চালু করুন (আপাতত দরকার নেই — ম্যানুয়াল last-4 যাচাই চলবে; চালু করতে মার্চেন্ট অ্যাকাউন্ট + API কী লাগবে)</label>
  <label><input type="checkbox" name="help_enabled" value="1" style="width:auto" {{ $settings['help_enabled'] ? 'checked' : '' }}> সাহায্য (Help) ফ্লোটিং বাটন দেখান</label>
</div>

<div class="card">
  <h3>হোম পেজের লেখা</h3>
  <label>হোম হেডিং</label><input type="text" name="home_heading" value="{{ $settings['home_heading'] }}">
  <label>হোম পরিচিতি (Intro)</label><textarea name="home_intro" rows="3">{{ $settings['home_intro'] }}</textarea>
  <label>ফোন সংক্রান্ত লেখা</label><input type="text" name="home_phone_text" value="{{ $settings['home_phone_text'] }}">
  <div class="row">
    <div><label>Messenger URL</label><input type="text" name="messenger_url" value="{{ $settings['messenger_url'] }}"></div>
    <div><label>WhatsApp নম্বর</label><input type="text" name="whatsapp_number" value="{{ $settings['whatsapp_number'] }}"></div>
  </div>
</div>

<div class="card">
  <h3>সাহায্য ভিডিও / লেখা</h3>
  <div class="row">
    <div><label>অর্ডার করার ভিডিও URL</label><input type="text" name="help_order_video" value="{{ $settings['help_order_video'] }}"></div>
    <div><label>প্রোডাক্টের ভিডিও URL</label><input type="text" name="help_product_video" value="{{ $settings['help_product_video'] }}"></div>
  </div>
  <label>প্রোডাক্ট সংক্রান্ত সাহায্য লেখা</label><textarea name="help_product_text" rows="3">{{ $settings['help_product_text'] }}</textarea>
</div>

<p><button class="btn" type="submit">সব সেটিংস সংরক্ষণ করুন</button></p>
</form>
@endsection
