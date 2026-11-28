@extends('admin.layout')
@section('title', 'অর্ডার '.$order->order_key)

@section('content')
<h2>অর্ডার {{ $order->order_key }} <span class="badge {{ $order->status }}">{{ $order->status }}</span></h2>
<p><a href="{{ route('admin.orders.index') }}">← সব অর্ডার</a> |
<a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank">ইনভয়েস / প্রিন্ট</a></p>

<div class="card">
  <div class="grid">
    <div><strong>কাস্টমার:</strong> {{ $order->customer_name }}<br><strong>ফোন:</strong> {{ $order->phone }}<br>
    @if($order->customer_facebook)<strong>ফেসবুক:</strong> {{ $order->customer_facebook }}<br>@endif
    <strong>ঠিকানা:</strong> {{ $order->address }} ({{ $order->delivery_area }})</div>
    <div><strong>সোর্স:</strong> {{ $order->order_source }}<br><strong>তারিখ:</strong> {{ $order->created_at }}<br>
    @if($order->confirmed_at)<strong>কনফার্মড:</strong> {{ $order->confirmed_at }}<br>@endif
    @if($order->merged_into_id)<strong>মার্জ হয়েছে অর্ডার #{{ $order->merged_into_id }}-এ</strong><br>@endif
    <strong>নোট:</strong> {{ $order->note ?? '—' }}</div>
    <div><strong>সাবটোটাল:</strong> ৳{{ number_format($order->subtotal, 2) }}<br>
    <strong>ডেলিভারি:</strong> ৳{{ number_format($order->delivery_charge, 2) }}<br>
    <strong>অ্যাডজাস্টমেন্ট:</strong> ৳{{ number_format($order->manual_adjustment, 2) }} @if($order->adjustment_note)({{ $order->adjustment_note }})@endif<br>
    <strong>মোট:</strong> ৳{{ number_format($order->total, 2) }}</div>
    <div><strong>Steadfast:</strong> {{ $order->steadfast_consignment_id ?? '—' }} @if($order->steadfast_tracking_code)({{ $order->steadfast_tracking_code }})@endif<br>
    <strong>SF স্ট্যাটাস:</strong> {{ $order->steadfast_status ?? '—' }}<br>
    <strong>কুরিয়ার:</strong> {{ $order->courier_type ?: '—' }} / {{ $order->courier_status ?: '—' }}<br>
    @if($order->steadfast_last_error)<span style="color:#b3261e">{{ $order->steadfast_last_error }}</span>@endif</div>
  </div>
</div>

<div class="card">
  <h3>আইটেম (স্ন্যাপশট)</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>কোড</th><th>ক্যাটাগরি</th><th>দাম</th><th>পরিমাণ</th><th>মোট</th></tr></thead>
    <tbody>
      @forelse($items as $it)
      <tr><td>{{ $it->snapshot_code }}</td><td>{{ $it->snapshot_category }}</td>
      <td>৳{{ number_format($it->snapshot_price, 2) }}</td><td>{{ $it->quantity }}</td>
      <td>৳{{ number_format($it->snapshot_price * $it->quantity, 2) }}</td></tr>
      @empty<tr><td colspan="5" class="muted">কোনো আইটেম নেই।</td></tr>@endforelse
    </tbody>
  </table></div>
</div>

<div class="row" style="align-items:flex-start">
  <div class="card" style="flex:1;min-width:260px">
    <h3>স্ট্যাটাস পরিবর্তন</h3>
    <form method="POST" action="{{ route('admin.orders.status', $order->id) }}">@csrf
      <label>নতুন স্ট্যাটাস</label>
      <select name="status">
        @foreach(['pending'=>'পেন্ডিং','confirmed'=>'কনফার্মড','cancelled'=>'বাতিল','archived'=>'আর্কাইভ'] as $k=>$v)
        <option value="{{ $k }}" {{ $order->status===$k?'selected':'' }}>{{ $v }}</option>@endforeach
      </select>
      <button class="btn" type="submit" style="margin-top:10px">আপডেট করুন</button>
    </form>
    <h3 style="margin-top:20px">কুরিয়ার বুকিং</h3>
    <form method="POST" action="{{ route('admin.orders.book-steadfast', $order->id) }}">@csrf
      <button class="btn" type="submit">Steadfast বুক করুন</button>
    </form>
    <form method="POST" action="{{ route('admin.orders.mark-sundarban', $order->id) }}" style="margin-top:8px">@csrf
      <button class="btn secondary" type="submit">সুন্দরবন বুকড চিহ্নিত করুন</button>
    </form>
  </div>

  <div class="card" style="flex:1;min-width:260px">
    <h3>নোট যোগ করুন</h3>
    <form method="POST" action="{{ route('admin.orders.note', $order->id) }}">@csrf
      <label>নোট</label><textarea name="note" rows="3" required></textarea>
      <button class="btn" type="submit" style="margin-top:10px">নোট যোগ করুন</button>
    </form>
    <h3 style="margin-top:20px">ম্যানুয়াল অ্যাডজাস্টমেন্ট</h3>
    <form method="POST" action="{{ route('admin.orders.adjust', $order->id) }}">@csrf
      <label>অ্যাডজাস্টমেন্ট (৳ — ছাড় হলে মাইনাস)</label>
      <input type="number" step="0.01" name="manual_adjustment" value="{{ $order->manual_adjustment }}" required>
      <label>কারণ</label><input type="text" name="adjustment_note" value="{{ $order->adjustment_note }}">
      <button class="btn" type="submit" style="margin-top:10px">সংরক্ষণ করুন</button>
    </form>
  </div>

  <div class="card" style="flex:1;min-width:260px">
    <h3>অন্য অর্ডারের সাথে মার্জ করুন</h3>
    @if($order->status === 'merged')
      <p class="muted">এই অর্ডারটি আগেই মার্জ করা হয়েছে।</p>
    @elseif($targets->count())
      <form method="POST" action="{{ route('admin.orders.merge', $order->id) }}" onsubmit="return confirm('এই অর্ডারের আইটেম টার্গেট অর্ডারে চলে যাবে এবং এই অর্ডারটি merged হবে। নিশ্চিত?')">@csrf
        <label>টার্গেট অর্ডার (একই ফোন নম্বর)</label>
        <select name="target_order_id">
          @foreach($targets as $t)<option value="{{ $t->id }}">#{{ $t->id }} — {{ $t->order_key }} (৳{{ number_format($t->total, 0) }}, {{ $t->status }})</option>@endforeach
        </select>
        <button class="btn danger" type="submit" style="margin-top:10px">মার্জ করুন</button>
      </form>
    @else
      <p class="muted">এই ফোন নম্বরের আর কোনো অর্ডার নেই।</p>
    @endif
  </div>
</div>

<div class="card">
  <h3>অ্যাক্টিভিটি টাইমলাইন</h3>
  @forelse($activities as $a)
    <p><strong>{{ $a->created_at }}</strong> — {{ $a->activity_type }}: {{ $a->message }}</p>
  @empty<p class="muted">কোনো অ্যাক্টিভিটি নেই।</p>@endforelse
</div>
@endsection
