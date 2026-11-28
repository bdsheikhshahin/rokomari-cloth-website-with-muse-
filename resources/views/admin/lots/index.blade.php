@extends('admin.layout')
@section('title', 'লট')

@section('content')
<h2>লট</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<div class="card">
  <h3>নতুন লট</h3>
  <form method="POST" action="{{ route('admin.lots.store') }}">@csrf
    <div class="row">
      <div><label>লট নম্বর * (যেমন L-101)</label><input type="text" name="lot_no" required></div>
      <div><label>ক্যাটাগরি *</label><select name="category_id" required>
        @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
      <div><button class="btn" type="submit">তৈরি করুন</button></div>
    </div>
  </form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>লট নম্বর</th><th>ক্যাটাগরি</th><th>প্রোডাক্ট</th><th>বিক্রি</th><th>স্ট্যাটাস</th><th>পাবলিশড</th><th></th></tr></thead>
  <tbody>
    @forelse($lots as $lot)
    <tr>
      <td>{{ $lot->lot_no }}</td><td>{{ $lot->category_id }}</td>
      <td>{{ $lot->product_count ?? 0 }}</td><td>{{ $lot->sold_count ?? 0 }}</td>
      <td><span class="badge {{ $lot->status==='published'?'confirmed':'' }}">{{ $lot->status==='published'?'পাবলিশড':'ড্রাফট' }}</span></td>
      <td>{{ $lot->published_at ?? '—' }}</td>
      <td>
        @if($lot->status !== 'published')
        <form method="POST" action="{{ route('admin.lots.publish', $lot->id) }}" style="display:inline">@csrf
          <button class="btn small" type="submit">পাবলিশ করুন</button></form>
        @else
        <form method="POST" action="{{ route('admin.lots.unpublish', $lot->id) }}" style="display:inline">@csrf
          <button class="btn small secondary" type="submit">আনপাবলিশ</button></form>
        @endif
        <form method="POST" action="{{ route('admin.lots.destroy', $lot->id) }}" style="display:inline" onsubmit="return confirm('লটটি মুছে ফেলবেন?')">@csrf @method('DELETE')
          <button class="btn small danger" type="submit">মুছুন</button></form>
      </td>
    </tr>
    @empty<tr><td colspan="7" class="muted">কোনো লট নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@endsection
