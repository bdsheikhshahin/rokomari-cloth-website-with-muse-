@extends('admin.layout')
@section('title', 'ক্যাটাগরি')

@section('content')
<h2>ক্যাটাগরি</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<p><a class="btn" href="{{ route('admin.categories.create') }}">নতুন ক্যাটাগরি</a></p>
<div class="table-wrap"><table>
  <thead><tr><th>নাম</th><th>স্লাগ</th><th>প্রিফিক্স</th><th>মোড</th><th>স্ট্যাটাস</th><th>সর্ট</th><th></th></tr></thead>
  <tbody>
    @forelse($categories as $c)
    <tr>
      <td>{{ $c->name }}</td><td>{{ $c->slug }}</td><td>{{ $c->code_prefix }}</td>
      <td>{{ $c->mode === 'shop' ? 'শপ' : 'লাইভ' }}</td>
      <td>{{ $c->status ? 'চালু' : 'বন্ধ' }}</td><td>{{ $c->sort_order }}</td>
      <td>
        <a class="btn small" href="{{ route('admin.categories.edit', $c->id) }}">এডিট</a>
        <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" style="display:inline" onsubmit="return confirm('ক্যাটাগরিটি মুছে ফেলবেন?')">@csrf @method('DELETE')
          <button class="btn small danger" type="submit">মুছুন</button>
        </form>
      </td>
    </tr>
    @empty<tr><td colspan="7" class="muted">কোনো ক্যাটাগরি নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@endsection
