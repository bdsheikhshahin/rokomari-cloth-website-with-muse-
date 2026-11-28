@extends('admin.layout')
@section('title', 'অর্ডার')

@section('content')
<h2>অর্ডার</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<div class="card">
  <form method="GET" action="{{ route('admin.orders.index') }}">
    <div class="row">
      <div><label>স্ট্যাটাস</label>
        <select name="status"><option value="">সব</option>
          @foreach(['pending'=>'পেন্ডিং','confirmed'=>'কনফার্মড','cancelled'=>'বাতিল','archived'=>'আর্কাইভ','merged'=>'মার্জড'] as $k=>$v)
          <option value="{{ $k }}" {{ $status===$k?'selected':'' }}>{{ $v }}</option>@endforeach
        </select></div>
      <div><label>তারিখ</label><input type="date" name="date" value="{{ $date }}"></div>
      <div style="flex:2"><label>খুঁজুন (ফোন / কোড / নাম / অর্ডার কী)</label><input type="text" name="search" value="{{ $search }}" placeholder="01XXXXXXXXX বা TAN-001"></div>
      <div><button class="btn" type="submit">খুঁজুন</button>
      <a class="btn secondary" href="{{ route('admin.orders.export', request()->only(['status','date'])) }}">CSV ডাউনলোড</a></div>
    </div>
  </form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>ID</th><th>অর্ডার কী</th><th>কাস্টমার</th><th>ফোন</th><th>মোট</th><th>স্ট্যাটাস</th><th>সোর্স</th><th>তারিখ</th><th></th></tr></thead>
  <tbody>
    @forelse($orders as $o)
    <tr>
      <td>{{ $o->id }}</td><td>{{ $o->order_key }}</td><td>{{ $o->customer_name }}</td><td>{{ $o->phone }}</td>
      <td>৳{{ number_format($o->total, 0) }}</td>
      <td><span class="badge {{ $o->status }}">{{ $o->status }}</span></td>
      <td>{{ $o->order_source }}</td><td>{{ $o->created_at }}</td>
      <td><a class="btn small" href="{{ route('admin.orders.show', $o->id) }}">দেখুন</a></td>
    </tr>
    @empty
    <tr><td colspan="9" class="muted">কোনো অর্ডার পাওয়া যায়নি।</td></tr>
    @endforelse
  </tbody>
</table></div>
@if(method_exists($orders, 'links'))<div style="margin-top:12px">{{ $orders->links() }}</div>@endif
@endsection
