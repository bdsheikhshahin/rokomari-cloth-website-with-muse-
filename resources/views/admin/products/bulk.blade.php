@extends('admin.layout')
@section('title', 'বাল্ক আপলোড')

@section('content')
<h2>বাল্ক আপলোড</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<p class="muted">একসাথে অনেক ছবি আপলোড করলে প্রতিটি ছবির জন্য আলাদা প্রোডাক্ট তৈরি হবে। কোড অটো তৈরি হবে — ক্যাটাগরি প্রিফিক্স + পরের নম্বর (যেমন TAN-001, TAN-002)।</p>
<form method="POST" action="{{ route('admin.products.bulk.store') }}" enctype="multipart/form-data">
  @csrf
  <div class="row">
    <div><label>ক্যাটাগরি *</label><select name="category_id" required>
      @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->code_prefix }})</option>@endforeach</select></div>
    <div><label>লট</label><select name="lot_id"><option value="">—</option>
      @foreach($lots as $l)<option value="{{ $l->id }}">{{ $l->lot_no }}</option>@endforeach</select></div>
  </div>
  <div class="row">
    <div><label>দাম (৳) * — সব প্রোডাক্টের একই দাম</label><input type="number" step="0.01" min="0" name="price" required></div>
    <div><label>কস্ট প্রাইস (৳)</label><input type="number" step="0.01" min="0" name="cost_price" value="0"></div>
    <div><label>স্টক (প্রতিটি)</label><input type="number" min="1" name="stock_quantity" value="1"></div>
    <div><label>মাল্টি-স্টক?</label>
      <select name="is_multi_stock"><option value="0">না</option><option value="1">হ্যাঁ</option></select></div>
  </div>
  <label>ছবিগুলো * (একাধিক ছবি একসাথে সিলেক্ট করুন)</label>
  <input type="file" name="images[]" accept="image/*" multiple required>
  <p style="margin-top:14px"><button class="btn" type="submit">আপলোড ও প্রোডাক্ট তৈরি করুন</button></p>
</form>
@endsection
