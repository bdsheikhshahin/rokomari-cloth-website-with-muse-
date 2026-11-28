@extends('admin.layout')
@section('title', 'মেসেঞ্জার অর্ডার')

@section('content')
<h2>মেসেঞ্জার অর্ডার</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<div class="card">
  <form method="POST" action="{{ route('admin.messenger-orders.parse') }}">@csrf
    <label>কাস্টমারের মেসেজ পেস্ট করুন</label>
    <textarea name="raw_text" rows="5" required placeholder="নাম, ফোন নম্বর, ঠিকানা, শাড়ির কোড...">{{ $rawText ?? '' }}</textarea>
    <p style="margin-top:10px"><button class="btn" type="submit">পার্স করুন</button></p>
  </form>
</div>

@if(isset($parsed))
<div class="card">
  <h3>পার্স করা তথ্য</h3>
  <p><strong>ফোন:</strong> {{ $parsed['phone'] ?? 'পাওয়া যায়নি' }}<br>
  <strong>ঠিকানা:</strong> {{ $parsed['address'] ?? '—' }}<br>
  <strong>কোড:</strong> {{ $parsed['codes'] ? implode(', ', $parsed['codes']) : 'কোনো কোড পাওয়া যায়নি' }}</p>
  @if($products->count())
  <div class="table-wrap"><table>
    <thead><tr><th>কোড</th><th>দাম</th><th>স্ট্যাটাস</th></tr></thead>
    <tbody>@foreach($products as $p)<tr><td>{{ $p->code }}</td><td>৳{{ number_format($p->price, 0) }}</td><td>{{ $p->status }}</td></tr>@endforeach</tbody>
  </table></div>
  @endif
  <form method="POST" action="{{ route('admin.messenger-orders.store') }}">@csrf
    <input type="hidden" name="raw_text" value="{{ $rawText }}">
    @foreach($parsed['codes'] ?? [] as $c)<input type="hidden" name="codes[]" value="{{ $c }}">@endforeach
    <div class="row">
      <div><label>নাম *</label><input type="text" name="name" value="{{ $parsed['name'] ?? '' }}" required></div>
      <div><label>ফোন *</label><input type="text" name="phone" value="{{ $parsed['phone'] ?? '' }}" required></div>
    </div>
    <label>ঠিকানা</label><textarea name="address" rows="2">{{ $parsed['address'] ?? '' }}</textarea>
    <div class="row">
      <div><label>ডেলিভারি এলাকা</label>
        <select name="delivery_area"><option value="inside">ঢাকার ভিতরে</option><option value="outside">ঢাকার বাইরে</option></select></div>
      <div><label>নোট</label><input type="text" name="note"></div>
    </div>
    <p style="margin-top:12px"><button class="btn" type="submit">অর্ডার তৈরি করুন</button></p>
  </form>
</div>
@endif

<h3>আগের মেসেঞ্জার অর্ডার</h3>
<div class="table-wrap"><table>
  <thead><tr><th>অর্ডার কী</th><th>কাস্টমার</th><th>ফোন</th><th>মোট</th><th>স্ট্যাটাস</th><th>তারিখ</th><th></th></tr></thead>
  <tbody>
    @forelse($orders as $o)
    <tr><td>{{ $o->order_key }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->phone }}</td>
    <td>৳{{ number_format($o->total, 0) }}</td><td>{{ $o->status }}</td><td>{{ $o->created_at }}</td>
    <td><a class="btn small" href="{{ route('admin.orders.show', $o->id) }}">দেখুন</a></td></tr>
    @empty<tr><td colspan="7" class="muted">কোনো মেসেঞ্জার অর্ডার নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@if(method_exists($orders, 'links'))<div style="margin-top:12px">{{ $orders->links() }}</div>@endif
@endsection
