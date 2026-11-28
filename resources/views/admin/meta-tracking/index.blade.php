@extends('admin.layout')
@section('title', 'Meta ট্র্যাকিং')

@section('content')
<h2>Meta ট্র্যাকিং</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif

<div class="card">
  <h3>Pixel / CAPI সেটিংস</h3>
  <form method="POST" action="{{ route('admin.meta-tracking.settings') }}">@csrf
    <div class="row">
      <div><label>Meta Pixel ID</label><input type="text" name="meta_pixel_id" value="{{ $settings['meta_pixel_id'] }}"></div>
      <div><label>API Version</label><input type="text" name="meta_api_version" value="{{ $settings['meta_api_version'] }}"></div>
    </div>
    <label>CAPI Access Token</label><input type="text" name="meta_capi_token" value="{{ $settings['meta_capi_token'] }}" autocomplete="off">
    <label>Test Event Code</label><input type="text" name="meta_test_event_code" value="{{ $settings['meta_test_event_code'] }}">
    <p style="margin-top:12px"><button class="btn" type="submit">সংরক্ষণ করুন</button></p>
  </form>
  <p><strong>ক্যাটালগ ফিড:</strong> <a href="/meta-catalog.xml" target="_blank">/meta-catalog.xml</a> <span class="muted">(ফিড রুটটি পাবলিক ফ্রন্টএন্ডের সাথে আসবে)</span></p>
</div>

<div class="card">
  <h3>বিজ্ঞাপন খরচ (দৈনিক এন্ট্রি)</h3>
  <p class="muted">মোট খরচ এ পর্যন্ত: ৳{{ number_format($totalSpend, 0) }}</p>
  <form method="POST" action="{{ route('admin.meta-tracking.spend') }}">@csrf
    <div class="row">
      <div><label>তারিখ *</label><input type="date" name="date" value="{{ today()->toDateString() }}" required></div>
      <div><label>সোর্স পেজ *</label><input type="text" name="source_page" placeholder="যেমন: facebook-live" required></div>
      <div><label>খরচ (৳) *</label><input type="number" step="0.01" min="0" name="amount_bdt" required></div>
      <div><button class="btn" type="submit">যোগ করুন</button></div>
    </div>
  </form>
  @if($spends->count())
  <div class="table-wrap" style="margin-top:12px"><table>
    <thead><tr><th>তারিখ</th><th>সোর্স পেজ</th><th>খরচ</th></tr></thead>
    <tbody>@foreach($spends as $s)<tr><td>{{ $s->date }}</td><td>{{ $s->source_page }}</td><td>৳{{ number_format($s->amount_bdt, 0) }}</td></tr>@endforeach</tbody>
  </table></div>
  @endif
</div>

<div class="card">
  <h3>ইভেন্ট লগ (সর্বশেষ ৫০টি)</h3>
  @if($events->count())
  <div class="table-wrap"><table>
    <thead><tr><th>ইভেন্ট</th><th>Event ID</th><th>অর্ডার</th><th>স্ট্যাটাস</th><th>সময়</th></tr></thead>
    <tbody>@foreach($events as $e)<tr>
      <td>{{ $e->event_name }}</td><td class="muted">{{ $e->event_id }}</td><td>{{ $e->order_id ?? '—' }}</td>
      <td>{{ $e->status }}</td><td>{{ $e->created_at }}</td></tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">কোনো ইভেন্ট লগ নেই।</p>@endif
</div>
@endsection
