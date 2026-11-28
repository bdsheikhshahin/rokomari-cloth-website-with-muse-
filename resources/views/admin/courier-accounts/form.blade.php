@extends('admin.layout')
@section('title', $account ? 'কুরিয়ার অ্যাকাউন্ট এডিট' : 'নতুন কুরিয়ার অ্যাকাউন্ট')

@section('content')
<h2>{{ $account ? 'কুরিয়ার অ্যাকাউন্ট এডিট' : 'নতুন কুরিয়ার অ্যাকাউন্ট' }}</h2>
<form method="POST" action="{{ $account ? route('admin.courier-accounts.update', $account->id) : route('admin.courier-accounts.store') }}">
  @csrf @if($account) @method('PUT') @endif
  <div class="row">
    <div><label>নাম *</label><input type="text" name="name" value="{{ old('name', $account->name ?? '') }}" required></div>
    <div><label>প্রোভাইডার</label>
      <select name="provider">
        @foreach(['steadfast'=>'Steadfast','sundarban'=>'সুন্দরবন','pathao'=>'Pathao','redx'=>'RedX'] as $k=>$v)
        <option value="{{ $k }}" {{ old('provider', $account->provider ?? 'steadfast')===$k?'selected':'' }}>{{ $v }}</option>@endforeach
      </select></div>
    <div><label>স্ট্যাটাস</label>
      <select name="status">
        <option value="1" {{ old('status', $account->status ?? 1)==1?'selected':'' }}>চালু</option>
        <option value="0" {{ old('status', $account->status ?? 1)==0?'selected':'' }}>বন্ধ</option>
      </select></div>
  </div>
  <label>API Key</label><input type="text" name="api_key" value="{{ old('api_key', $account->api_key ?? '') }}" autocomplete="off">
  <label>Secret Key</label><input type="text" name="secret_key" value="{{ old('secret_key', $account->secret_key ?? '') }}" autocomplete="off">
  <label>Base URL (খালি রাখলে ডিফল্ট)</label><input type="text" name="base_url" value="{{ old('base_url', $account->base_url ?? '') }}" placeholder="https://portal.steadfast.com.bd/api/v1">
  <p style="margin-top:14px"><button class="btn" type="submit">সংরক্ষণ করুন</button>
  <a class="btn secondary" href="{{ route('admin.courier-accounts.index') }}">ফিরে যান</a></p>
</form>
@endsection
