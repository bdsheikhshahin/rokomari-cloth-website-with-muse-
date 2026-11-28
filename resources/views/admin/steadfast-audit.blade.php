@extends('admin.layout')
@section('title', 'Steadfast অডিট')
@section('content')
<h2>Steadfast Payment Audit</h2>
<p class="muted">কোন পার্সেলের COD কত পাওয়ার কথা — ডেলিভারি হওয়া অর্ডারের মোট টাকাই প্রত্যাশিত COD। বাতিল/ফেরত পার্সেলের COD ৳০ ধরা হয়।</p>

<div class="card">
  <form method="GET" action="{{ route('admin.steadfast-audit') }}">
    <div class="row">
      <div><label>শুরুর তারিখ</label><input type="date" name="from" value="{{ $from }}"></div>
      <div><label>শেষের তারিখ</label><input type="date" name="to" value="{{ $to }}"></div>
      <div><button class="btn" type="submit">ফিল্টার</button></div>
    </div>
  </form>
</div>

<div class="card">
  <div class="grid">
    <div class="stat"><div class="label">বুকড পার্সেল</div><div class="value">{{ $summary['booked'] }}</div></div>
    <div class="stat"><div class="label">ডেলিভারি হয়েছে</div><div class="value">{{ $summary['delivered'] }}</div></div>
    <div class="stat"><div class="label">প্রত্যাশিত COD</div><div class="value">৳{{ number_format($summary['expected_cod'], 0) }}</div></div>
    <div class="stat"><div class="label">অর্ডারের মোট টাকা</div><div class="value">৳{{ number_format($summary['orders_total'], 0) }}</div></div>
  </div>
</div>

<div class="card">
  @if($rows->isEmpty())
    <p class="muted">এই সময়ে কোনো Steadfast বুকিং নেই। Sandbox মোডে বুকিং করলে এখানে টেস্ট কনসাইনমেন্ট দেখাবে।</p>
  @else
  <div class="table-wrap"><table>
    <thead><tr><th>অর্ডার</th><th>কাস্টমার</th><th>Consignment</th><th>Tracking</th><th>SF Status</th><th>অবস্থা</th><th>অর্ডার টাকা</th><th>প্রত্যাশিত COD</th></tr></thead>
    <tbody>
      @foreach($rows as $r)
      <tr>
        <td><a href="{{ route('admin.orders.show', $r['order']->id) }}">#{{ $r['order']->id }}</a></td>
        <td>{{ $r['order']->customer_name }}</td>
        <td>{{ $r['order']->steadfast_consignment_id }}</td>
        <td>{{ $r['order']->steadfast_tracking_code }}</td>
        <td>{{ $r['order']->steadfast_status ?: '—' }}</td>
        <td>{{ $r['status_label'] }}</td>
        <td>৳{{ number_format($r['order']->total, 0) }}</td>
        <td><strong>৳{{ number_format($r['expected_cod'], 0) }}</strong></td>
      </tr>
      @endforeach
    </tbody>
  </table></div>
  @endif
</div>
@endsection
