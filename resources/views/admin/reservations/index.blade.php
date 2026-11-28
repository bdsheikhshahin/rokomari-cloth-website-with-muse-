@extends('admin.layout')
@section('title', 'রিজার্ভেশন')

@section('content')
<h2>রিজার্ভেশন</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<p class="muted">মেয়াদ শেষ হলে রিজার্ভেশন নিজে থেকেই ছেড়ে যায় (scheduler)। এখানে হাতে ছেড়ে দেওয়া বা sold করা যায়।</p>
<div class="table-wrap"><table>
  <thead><tr><th>প্রোডাক্ট</th><th>পরিমাণ</th><th>দাম</th><th>মেয়াদ শেষ</th><th>সেশন</th><th></th></tr></thead>
  <tbody>
    @forelse($reservations as $r)
    <tr>
      <td>{{ $r->product_code ?? ('#'.$r->product_id) }} ({{ $r->product_status ?? '' }})</td>
      <td>{{ $r->quantity }}</td><td>৳{{ number_format($r->product_price ?? 0, 0) }}</td>
      <td>{{ $r->expires_at }}</td><td class="muted">{{ \Illuminate\Support\Str::limit($r->session_token ?? '', 12) }}</td>
      <td>
        <form method="POST" action="{{ route('admin.reservations.release', $r->id) }}" style="display:inline">@csrf
          <button class="btn small secondary" type="submit">ছেড়ে দিন</button></form>
        <form method="POST" action="{{ route('admin.reservations.mark-sold', $r->id) }}" style="display:inline" onsubmit="return confirm('প্রোডাক্টটি sold হিসেবে চিহ্নিত হবে। নিশ্চিত?')">@csrf
          <button class="btn small" type="submit">Sold করুন</button></form>
      </td>
    </tr>
    @empty<tr><td colspan="6" class="muted">কোনো সক্রিয় রিজার্ভেশন নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@endsection
