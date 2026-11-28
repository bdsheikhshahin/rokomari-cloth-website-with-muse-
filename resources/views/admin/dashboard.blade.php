@extends('admin.layout')
@section('title', 'ড্যাশবোর্ড')

@section('content')
<h2>ড্যাশবোর্ড</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif

<div class="card">
  <form method="GET" action="{{ route('admin.dashboard') }}">
    <div class="row">
      <div><label>শুরুর তারিখ</label><input type="date" name="from" value="{{ $from }}"></div>
      <div><label>শেষের তারিখ</label><input type="date" name="to" value="{{ $to }}"></div>
      <div><button class="btn" type="submit">ফিল্টার</button>
      <a class="btn secondary" href="{{ route('admin.dashboard') }}">আজকে</a></div>
      <div style="flex:2;text-align:right">
        <label style="display:inline"><input type="checkbox" id="soundToggle" style="width:auto"> নতুন অর্ডারের শব্দ</label>
        <span id="newOrderAlert" class="badge" style="display:none;background:#ffe08a"></span>
      </div>
    </div>
  </form>
</div>

<h3>অর্ডার ও বিক্রি ({{ $from }} — {{ $to }})</h3>
<div class="grid">
  <div class="stat"><div class="label">মোট অর্ডার</div><div class="value">{{ $sales['total_orders'] }}</div></div>
  <div class="stat"><div class="label">বিক্রি হওয়া শাড়ি (পিস)</div><div class="value">{{ $sales['pieces'] }}</div></div>
  <div class="stat"><div class="label">কনফার্মড টাকা</div><div class="value">৳{{ number_format($sales['confirmed_amount'], 0) }}</div></div>
  <div class="stat"><div class="label">পেন্ডিং</div><div class="value">{{ $sales['pending'] }}</div></div>
  <div class="stat"><div class="label">কনফার্মড</div><div class="value">{{ $sales['confirmed'] }}</div></div>
  <div class="stat"><div class="label">বাতিল</div><div class="value">{{ $sales['cancelled'] }}</div></div>
  <div class="stat"><div class="label">পার্সেল মিসিং</div><div class="value" style="color:#b3261e">{{ $sales['parcel_missing'] }}</div></div>
</div>

<div class="card">
  <h3>শিফট / ব্যাচ বিক্রি কাউন্টার</h3>
  <p class="muted">ব্যাচ শুরু: {{ $batchStartedAt ?? $shiftStart.' (আজকের শুরু — এখনো ব্যাচ শুরু করা হয়নি)' }}</p>
  <div class="grid">
    <div class="stat"><div class="label">অর্ডার</div><div class="value">{{ $shift['orders'] }}</div></div>
    <div class="stat"><div class="label">শাড়ি (পিস)</div><div class="value">{{ $shift['pieces'] }}</div></div>
    <div class="stat"><div class="label">কনফার্মড টাকা</div><div class="value">৳{{ number_format($shift['amount'], 0) }}</div></div>
    <div class="stat"><div class="label">কনফার্মড / পেন্ডিং / বাতিল</div><div class="value" style="font-size:18px">{{ $shift['confirmed'] }} / {{ $shift['pending'] }} / {{ $shift['cancelled'] }}</div></div>
  </div>
  <form method="POST" action="{{ route('admin.batch.start') }}" onsubmit="return confirm('নতুন ব্যাচ শুরু করবেন? বর্তমান ব্যাচটি Shift History-তে জমা হবে।')">
    @csrf
    <button class="btn" type="submit">নতুন ব্যাচ শুরু করুন</button>
  </form>
</div>

<div class="card">
  <h3>লাভের হিসাব ({{ $from }} — {{ $to }})</h3>
  <div class="grid">
    <div class="stat"><div class="label">কনফার্মড বিক্রি</div><div class="value">৳{{ number_format($profit['confirmed_amount'], 0) }}</div></div>
    <div class="stat"><div class="label">মোট কস্ট (cost_price &gt; 0 ধরা হয়েছে)</div><div class="value">৳{{ number_format($profit['cost_total'], 0) }}</div></div>
    <div class="stat"><div class="label">লাভ (বিক্রি − কস্ট)</div><div class="value" style="color:#0b6e4f">৳{{ number_format($profit['profit'], 0) }}</div></div>
  </div>
  <p class="muted">যেসব প্রোডাক্টে cost_price বসানো হয়নি, সেগুলো কস্ট হিসাবে ধরা হয়নি। কুরিয়ার চার্জ এখানে বাদ দেওয়া হয়নি।</p>
</div>

@if($lowStock->count())
<div class="card" style="border-color:#e0a800">
  <h3>⚠️ স্টক প্রায় শেষ (২ বা কম আছে)</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>কোড</th><th>লট</th><th>দাম</th><th>স্টক</th></tr></thead>
    <tbody>
      @foreach($lowStock as $p)
      <tr><td>{{ $p->code }}</td><td>{{ $p->lot_no }}</td><td>৳{{ number_format($p->price, 0) }}</td><td><strong>{{ $p->stock_quantity }}</strong></td></tr>
      @endforeach
    </tbody>
  </table></div>
</div>
@endif

<div class="card">
  <h3>ক্যাটাগরি অনুযায়ী বিক্রি — তারিখ অনুযায়ী (ডেলিভারি চার্জ বাদ)</h3>
  @if($categorySalesDate->count())
  <div class="table-wrap"><table>
    <thead><tr><th>ক্যাটাগরি</th><th>পিস</th><th>টাকা</th></tr></thead>
    <tbody>@foreach($categorySalesDate as $c)<tr><td>{{ $c->category }}</td><td>{{ $c->pieces }}</td><td>৳{{ number_format($c->amount, 0) }}</td></tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">এই তারিখে কোনো বিক্রি নেই।</p>@endif
</div>

<div class="card">
  <h3>ক্যাটাগরি অনুযায়ী বিক্রি — শিফট অনুযায়ী (ডেলিভারি চার্জ বাদ)</h3>
  @if($categorySalesShift->count())
  <div class="table-wrap"><table>
    <thead><tr><th>ক্যাটাগরি</th><th>পিস</th><th>টাকা</th></tr></thead>
    <tbody>@foreach($categorySalesShift as $c)<tr><td>{{ $c->category }}</td><td>{{ $c->pieces }}</td><td>৳{{ number_format($c->amount, 0) }}</td></tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">এই শিফটে কোনো বিক্রি নেই।</p>@endif
</div>

<div class="card">
  <h3>Shift History (আগের ব্যাচ)</h3>
  @if(count($history))
  <div class="table-wrap"><table>
    <thead><tr><th>শুরু</th><th>শেষ</th><th>অর্ডার</th><th>পিস</th><th>টাকা</th><th>কনফার্মড / পেন্ডিং / বাতিল</th></tr></thead>
    <tbody>@foreach($history as $h)<tr>
      <td>{{ $h['started_at'] ?? '' }}</td><td>{{ $h['ended_at'] ?? '' }}</td>
      <td>{{ $h['orders'] ?? 0 }}</td><td>{{ $h['pieces'] ?? 0 }}</td>
      <td>৳{{ number_format($h['amount'] ?? 0, 0) }}</td>
      <td>{{ $h['confirmed'] ?? 0 }} / {{ $h['pending'] ?? 0 }} / {{ $h['cancelled'] ?? 0 }}</td>
    </tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">এখনো কোনো পুরোনো ব্যাচ নেই।</p>@endif
  <form method="GET" action="{{ route('admin.dashboard') }}" style="margin-top:12px">
    <input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}">
    <div class="row">
      <div><label>কাস্টম শুরু (তারিখ ও সময়)</label><input type="datetime-local" name="hist_from" value="{{ $histFrom }}"></div>
      <div><label>কাস্টম শেষ (তারিখ ও সময়)</label><input type="datetime-local" name="hist_to" value="{{ $histTo }}"></div>
      <div><button class="btn secondary" type="submit">রিপোর্ট দেখুন</button></div>
    </div>
  </form>
  @if($histReport)
  <p><strong>কাস্টম রিপোর্ট:</strong> {{ $histReport['from'] }} — {{ $histReport['to'] }} :
  {{ $histReport['orders'] }}টি কনফার্মড অর্ডার, {{ $histReport['pieces'] }} পিস, ৳{{ number_format($histReport['amount'], 0) }} (সর্বোচ্চ ৫০০টি অর্ডার ধরা হয়েছে)।</p>
  @endif
</div>

<div class="card">
  <h3>কুরিয়ার স্ট্যাটাস ({{ $from }} — {{ $to }})</h3>
  <div class="grid">
    <div class="stat"><div class="label">Steadfast বুকড</div><div class="value">{{ $courier['steadfast_booked'] }}</div></div>
    <div class="stat"><div class="label">সুন্দরবন বুকড</div><div class="value">{{ $courier['sundarban_booked'] }}</div></div>
    <div class="stat"><div class="label">SF ডেলিভারড</div><div class="value">{{ $courier['sf_delivered'] }}</div></div>
    <div class="stat"><div class="label">SF পেন্ডিং</div><div class="value">{{ $courier['sf_pending'] }}</div></div>
    <div class="stat"><div class="label">SF বাতিল</div><div class="value">{{ $courier['sf_cancelled'] }}</div></div>
    <div class="stat"><div class="label">SF আংশিক ডেলিভারি</div><div class="value">{{ $courier['sf_partial'] }}</div></div>
  </div>
</div>

<div class="card">
  <h3>পার্সেল মিসিং — সেরা ১০টি (কনফার্মড কিন্তু কুরিয়ার বুকিং হয়নি)</h3>
  @if($parcelMissing->count())
  <div class="table-wrap"><table>
    <thead><tr><th>অর্ডার</th><th>কাস্টমার</th><th>ফোন</th><th>টাকা</th><th>তারিখ</th><th></th></tr></thead>
    <tbody>@foreach($parcelMissing as $o)<tr>
      <td>{{ $o->order_key }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->phone }}</td>
      <td>৳{{ number_format($o->total, 0) }}</td><td>{{ $o->created_at }}</td>
      <td><a class="btn small" href="{{ route('admin.orders.show', $o->id) }}">খুলুন</a></td>
    </tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">কোনো পার্সেল মিসিং নেই।</p>@endif
</div>

<div class="card">
  <h3>লাইভ ক্যাটালগ লট</h3>
  @if($lots->count())
  <div class="table-wrap"><table>
    <thead><tr><th>লট নম্বর</th><th>প্রোডাক্ট</th><th>বিক্রি</th><th>স্ট্যাটাস</th><th></th></tr></thead>
    <tbody>@foreach($lots as $lot)<tr>
      <td>{{ $lot->lot_no }}</td><td>{{ $lot->product_count ?? 0 }}</td><td>{{ $lot->sold_count ?? 0 }}</td>
      <td><span class="badge {{ $lot->status === 'published' ? 'confirmed' : '' }}">{{ $lot->status === 'published' ? 'পাবলিশড' : 'ড্রাফট' }}</span></td>
      <td>
        @if($lot->status !== 'published')
        <form method="POST" action="{{ route('admin.lots.publish', $lot->id) }}" style="display:inline">@csrf
          <button class="btn small" type="submit">পাবলিশ করুন</button>
        </form>
        @endif
      </td>
    </tr>@endforeach</tbody>
  </table></div>
  @else<p class="muted">কোনো লট নেই।</p>@endif
</div>

<div class="card">
  <h3>রিজার্ভেশন সেটিংস</h3>
  <form method="POST" action="{{ route('admin.reservation-settings.update') }}">
    @csrf
    <div class="row">
      <div><label>রিজার্ভেশন সময় (মিনিট, ৫–১৪৪০)</label>
      <input type="number" name="reservation_minutes" min="5" max="1440" value="{{ $reservationMinutes }}" required></div>
      <div><button class="btn" type="submit">সংরক্ষণ করুন</button></div>
    </div>
    <p class="muted">সময় শেষ হলে প্রোডাক্ট আবার available হয়ে যাবে।</p>
  </form>
</div>
@endsection

@section('scripts')
<script>
let lastId = {{ $latestOrderId }};
const alertEl = document.getElementById('newOrderAlert');
const soundEl = document.getElementById('soundToggle');
let audioCtx = null;
function beep(){ if(!soundEl.checked) return; try{ audioCtx = audioCtx || new (window.AudioContext||window.webkitAudioContext)(); const o=audioCtx.createOscillator(), g=audioCtx.createGain(); o.connect(g); g.connect(audioCtx.destination); o.frequency.value=880; g.gain.value=0.15; o.start(); o.stop(audioCtx.currentTime+0.4); }catch(e){} }
async function poll(){
  try{
    const r = await fetch('{{ route('admin.api.new-orders') }}?since_id=' + lastId);
    const d = await r.json();
    if(d.orders && d.orders.length){
      lastId = d.orders[d.orders.length-1].id;
      alertEl.style.display = 'inline-block';
      alertEl.textContent = d.orders.length + 'টি নতুন অর্ডার এসেছে — ' + d.orders.map(o=>o.customer_name+' (৳'+o.total+')').join(', ');
      beep();
    }
  }catch(e){}
  setTimeout(poll, 30000);
}
setTimeout(poll, 30000);
</script>
@endsection
