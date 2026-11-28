@extends('admin.layout')
@section('title', $product ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট')

@section('content')
<h2>{{ $product ? 'প্রোডাক্ট এডিট: '.$product->code : 'নতুন প্রোডাক্ট' }}</h2>
<form method="POST" action="{{ $product ? route('admin.products.update', $product->id) : route('admin.products.store') }}" enctype="multipart/form-data">
  @csrf @if($product) @method('PUT') @endif
  <div class="row">
    <div><label>ক্যাটাগরি *</label><select name="category_id" required>
      @foreach($categories as $c)<option value="{{ $c->id }}" {{ old('category_id', $product->category_id ?? '')==$c->id?'selected':'' }}>{{ $c->name }} ({{ $c->code_prefix }})</option>@endforeach</select></div>
    <div><label>লট</label><select name="lot_id"><option value="">—</option>
      @foreach($lots as $l)<option value="{{ $l->id }}" {{ old('lot_id', $product->lot_id ?? '')==$l->id?'selected':'' }}>{{ $l->lot_no }}</option>@endforeach</select></div>
    <div><label>কোড (খালি রাখলে অটো)</label><input type="text" name="code" value="{{ old('code', $product->code ?? '') }}"></div>
  </div>
  <div class="row">
    <div><label>বিক্রয় দাম (৳) *</label><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price ?? '') }}" required></div>
    <div><label>কস্ট প্রাইস (৳)</label><input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}"></div>
    <div><label>স্টক</label><input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 1) }}" required></div>
  </div>
  <div class="row">
    <div><label>মাল্টি-স্টক?</label>
      <select name="is_multi_stock">
        <option value="0" {{ old('is_multi_stock', $product->is_multi_stock ?? 0)==0?'selected':'' }}>না (এক পিস)</option>
        <option value="1" {{ old('is_multi_stock', $product->is_multi_stock ?? 0)==1?'selected':'' }}>হ্যাঁ</option>
      </select></div>
    <div><label>স্ট্যাটাস</label>
      <select name="status">
        @foreach(['available'=>'Available','sold'=>'Sold','hidden'=>'Hidden'] as $k=>$v)
        <option value="{{ $k }}" {{ old('status', $product->status ?? 'available')===$k?'selected':'' }}>{{ $v }}</option>@endforeach
      </select></div>
    <div><label>ছবি</label><input type="file" name="image" accept="image/*"></div>
  </div>
  @if($product && $product->image_path)<p class="muted">বর্তমান ছবি: {{ $product->image_path }}</p>@endif
  <p style="margin-top:14px"><button class="btn" type="submit">সংরক্ষণ করুন</button>
  <a class="btn secondary" href="{{ route('admin.products.index') }}">ফিরে যান</a></p>
</form>
@endsection
