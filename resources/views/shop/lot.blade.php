@extends('layouts.app')
@section('title', 'Lot '.$lot->lot_no.' — রকমারি ক্লথ')
@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 py-6">
    <nav class="text-sm text-stone-500 mb-3"><a href="{{ url('/') }}" class="hover:text-rose-700">হোম</a> / <span class="font-bold text-stone-700">Lot {{ $lot->lot_no }}</span></nav>
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-1">🔴 লাইভ লট {{ $lot->lot_no }}</h1>
    <p class="text-stone-500 text-sm mb-5">{{ $category?->name }} · এক পিস করে — পছন্দ হলেই কার্টে যোগ করুন, নাহলে অন্য কেউ নিয়ে নেবে</p>

    <form method="GET" class="bg-white rounded-2xl shadow p-3 mb-5 flex flex-wrap gap-2 items-center">
        <input name="q" value="{{ $q }}" placeholder="কোড দিয়ে খুঁজুন..." class="flex-1 min-w-[160px] border border-stone-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-400">
        <select name="sort" class="border border-stone-200 rounded-xl px-3 py-2 text-sm bg-white">
            <option value="newest" @selected($sort==='newest')>নতুন আগে</option>
            <option value="code" @selected($sort==='code')>কোড অনুযায়ী</option>
            <option value="available" @selected($sort==='available')>অ্যাভেইলেবল আগে</option>
        </select>
        <label class="flex items-center gap-1.5 text-sm font-semibold"><input type="checkbox" name="hide_sold" value="1" @checked($hideSold) class="accent-rose-600 w-4 h-4"> বিক্রি হওয়া লুকান</label>
        <button class="bg-rose-600 text-white font-bold px-4 py-2 rounded-xl text-sm">খুঁজুন</button>
    </form>

    @if($products->isEmpty())
        <p class="text-stone-500 bg-white rounded-2xl p-8 text-center">এই লটে কোনো শাড়ি পাওয়া যায়নি।</p>
    @endif
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach($products as $p) @include('shop.partials.product-card', ['p' => $p]) @endforeach
    </div>
    <div class="mt-6">{{ $products->links() }}</div>
</div>
@endsection
@section('scripts')
<script>dataLayer.push({event:'view_item_list', ecommerce:{item_list_name:'Lot {{ $lot->lot_no }}', items: @json($products->map(fn($p)=>['item_id'=>$p->code,'price'=>(float)$p->price])->values())}});</script>
@endsection
