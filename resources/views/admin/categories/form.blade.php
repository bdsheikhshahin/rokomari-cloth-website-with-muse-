@extends('admin.layout')
@section('title', $category ? 'ক্যাটাগরি এডিট' : 'নতুন ক্যাটাগরি')

@section('content')
<h2>{{ $category ? 'ক্যাটাগরি এডিট: '.$category->name : 'নতুন ক্যাটাগরি' }}</h2>
<form method="POST" action="{{ $category ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}">
  @csrf @if($category) @method('PUT') @endif
  <div class="row">
    <div><label>নাম *</label><input type="text" name="name" value="{{ old('name', $category->name ?? '') }}" required></div>
    <div><label>কোড প্রিফিক্স * (যেমন TAN)</label><input type="text" name="code_prefix" value="{{ old('code_prefix', $category->code_prefix ?? '') }}" required></div>
  </div>
  <div class="row">
    <div><label>মোড</label>
      <select name="mode">
        <option value="live" {{ old('mode', $category->mode ?? 'live')==='live'?'selected':'' }}>লাইভ</option>
        <option value="shop" {{ old('mode', $category->mode ?? '')==='shop'?'selected':'' }}>শপ</option>
      </select></div>
    <div><label>স্ট্যাটাস</label>
      <select name="status">
        <option value="1" {{ old('status', $category->status ?? 1)==1?'selected':'' }}>চালু</option>
        <option value="0" {{ old('status', $category->status ?? 1)==0?'selected':'' }}>বন্ধ</option>
      </select></div>
    <div><label>সর্ট অর্ডার</label><input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
    <div><label>অ্যাডভান্স ডেলিভারি আবশ্যক?</label>
      <select name="advance_delivery_required">
        <option value="0" {{ old('advance_delivery_required', $category->advance_delivery_required ?? 0)==0?'selected':'' }}>না</option>
        <option value="1" {{ old('advance_delivery_required', $category->advance_delivery_required ?? 0)==1?'selected':'' }}>হ্যাঁ</option>
      </select></div>
  </div>
  <div class="row">
    <div><label>Messenger URL</label><input type="text" name="messenger_url" value="{{ old('messenger_url', $category->messenger_url ?? '') }}"></div>
    <div><label>WhatsApp নম্বর</label><input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $category->whatsapp_number ?? '') }}"></div>
  </div>
  <div class="row">
    <div><label>সাহায্য — অর্ডার ভিডিও শিরোনাম</label><input type="text" name="help_order_title" value="{{ old('help_order_title', $category->help_order_title ?? '') }}"></div>
    <div><label>সাহায্য — অর্ডার ভিডিও URL</label><input type="text" name="help_order_video" value="{{ old('help_order_video', $category->help_order_video ?? '') }}"></div>
  </div>
  <div class="row">
    <div><label>সাহায্য — প্রোডাক্ট ভিডিও শিরোনাম</label><input type="text" name="help_product_title" value="{{ old('help_product_title', $category->help_product_title ?? '') }}"></div>
    <div><label>সাহায্য — প্রোডাক্ট ভিডিও URL</label><input type="text" name="help_product_video" value="{{ old('help_product_video', $category->help_product_video ?? '') }}"></div>
  </div>
  <label>সাহায্য — প্রোডাক্ট বিবরণ</label>
  <textarea name="help_product_text" rows="3">{{ old('help_product_text', $category->help_product_text ?? '') }}</textarea>
  <p style="margin-top:14px"><button class="btn" type="submit">সংরক্ষণ করুন</button>
  <a class="btn secondary" href="{{ route('admin.categories.index') }}">ফিরে যান</a></p>
</form>
@endsection
