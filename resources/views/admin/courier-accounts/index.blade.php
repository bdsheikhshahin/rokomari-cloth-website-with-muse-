@extends('admin.layout')
@section('title', 'কুরিয়ার অ্যাকাউন্ট')

@section('content')
<h2>কুরিয়ার অ্যাকাউন্ট</h2>
@if($notice)<div class="alert warn">{{ $notice }}</div>@endif
<p><a class="btn" href="{{ route('admin.courier-accounts.create') }}">নতুন অ্যাকাউন্ট</a></p>
<div class="table-wrap"><table>
  <thead><tr><th>নাম</th><th>প্রোভাইডার</th><th>Base URL</th><th>স্ট্যাটাস</th><th></th></tr></thead>
  <tbody>
    @forelse($accounts as $a)
    <tr>
      <td>{{ $a->name }}</td><td>{{ $a->provider }}</td><td class="muted">{{ $a->base_url ?? '—' }}</td>
      <td>{{ $a->status ? 'চালু' : 'বন্ধ' }}</td>
      <td>
        <form method="POST" action="{{ route('admin.courier-accounts.test', $a->id) }}" style="display:inline">@csrf
          <button class="btn small secondary" type="submit">সংযোগ পরীক্ষা</button></form>
        <a class="btn small" href="{{ route('admin.courier-accounts.edit', $a->id) }}">এডিট</a>
        <form method="POST" action="{{ route('admin.courier-accounts.destroy', $a->id) }}" style="display:inline" onsubmit="return confirm('অ্যাকাউন্টটি মুছে ফেলবেন?')">@csrf @method('DELETE')
          <button class="btn small danger" type="submit">মুছুন</button></form>
      </td>
    </tr>
    @empty<tr><td colspan="5" class="muted">কোনো কুরিয়ার অ্যাকাউন্ট নেই।</td></tr>@endforelse
  </tbody>
</table></div>
@endsection
