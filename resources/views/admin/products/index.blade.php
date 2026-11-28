@extends('admin.layout')
@section('title', 'প্রোডাক্ট')

@section('content')
<h2>প্রোডাক্ট</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<p><a class="btn" href="{{ route('admin.products.create') }}">নতুন প্রোডাক্ট</a>
<a class="btn secondary" href="{{ route('admin.products.bulk') }}">বাল্ক আপলোড</a></p>
<div class="card">
  <form method="GET" action="{{ route('admin.products.index') }}">
    <div class="row">
      <div><label>ক্যাটাগরি</label><select name="category_id"><option value="">সব</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" {{ (string)$categoryId===(string)$c->id?'selected':'' }}>{{ $c->name }}</option>@endforeach</select></div>
      <div><label>লট</label><select name="lot_id"><option value="">সব</option>
        @foreach($lots as $l)<option value="{{ $l->id }}" {{ (string)$lotId===(string)$l->id?'selected':'' }}>{{ $l->lot_no }}</option>@endforeach</select></div>
      <div><label>স্ট্যাটাস</label><select name="status"><option value="">সব</option>
        @foreach(['available'=>'Available','sold'=>'Sold','hidden'=>'Hidden'] as $k=>$v)<option value="{{ $k }}" {{ $status===$k?'selected':'' }}>{{ $v }}</option>@endforeach</select></div>
      <div><label>কোড খুঁজুন</label><input type="text" name="search" value="{{ $search }}"></div>
      <div><button class="btn" type="submit">ফিল্টার</button></div>
    </div>
  </form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>কোড</th><th>লট</th><th>দাম</th><th>কস্ট</th><th>স্টক</th><th>স্ট্যাটাস</th><th></th></tr></thead>
  <tbody>
    @forelse($products as $p)
    <tr>
      <td>{{ $p->code }}</td><td>{{ $p->lot_no }}</td>
      <td>৳{{ number_format($p->price, 0) }}</td><td>৳{{ number_format($p->cost_price, 0) }}</td>
      <td>{{ $p->stock_quantity }}</td>
      <td><span class="badge {{ $p->status==='available'?'confirmed':($p->status==='sold'?'cancelled':'') }}">{{ $p->status }}</span></td>
      <td>
        <a class="btn small" href="{{ route('admin.products.edit', $p->id) }}">এডিট</a>
        <form method="POST" action="{{ route('admin.products.destroy', $p->id) }}" style="display:inline" onsubmit="return confirm('প্রোডাক্টটি মুছে ফেলবেন?')">@csrf @method('DELETE')
          <button class="btn small danger" type="submit">মুছুন</button>
        </form>
      </td>
    </tr>
    @empty<tr><td colspan="7" class="muted">কোনো প্রোডাক্ট নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@if(method_exists($products, 'links'))<div style="margin-top:12px">{{ $products->links() }}</div>@endif
@endsection
