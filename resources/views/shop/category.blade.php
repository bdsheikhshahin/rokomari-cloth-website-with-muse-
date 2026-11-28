@extends('layouts.app')
@section('title', $category->name.' — রকমারি ক্লথ')
@section('content')
<div class="max-w-[1180px] mx-auto px-3 sm:px-4 py-6">
    <nav class="text-sm text-stone-500 mb-3"><a href="{{ url('/') }}" class="hover:text-[#0b63ce]">হোম</a> / <span class="font-bold text-stone-700">{{ $category->name }}</span></nav>
    <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">🟢 {{ $category->name }}</h1>
            <p class="text-[#666] text-sm mt-1">পছন্দের শাড়ি নির্বাচন করে অর্ডার করুন।</p>
        </div>
        <div class="flex gap-2">
            @if($category->messenger_url)<a href="{{ $category->messenger_url }}" target="_blank" class="text-sm font-bold bg-[#168AFF] text-white px-3 py-2 rounded-full">Messenger</a>@endif
            @if($category->whatsapp_number)<a href="https://wa.me/88{{ ltrim($category->whatsapp_number,'0') }}" target="_blank" class="text-sm font-bold bg-[#25D366] text-white px-3 py-2 rounded-full">WhatsApp</a>@endif
        </div>
    </div>

    <form method="GET" class="bg-white rounded-2xl shadow p-3 mb-5 flex flex-wrap gap-2 items-center">
        <input name="q" value="{{ $q }}" placeholder="কোড দিয়ে খুঁজুন..." class="flex-1 min-w-[160px] border border-stone-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        <select name="sort" class="border border-stone-200 rounded-xl px-3 py-2 text-sm bg-white">
            <option value="newest" @selected($sort==='newest')>নতুন আগে</option>
            <option value="code" @selected($sort==='code')>কোড অনুযায়ী</option>
            <option value="available" @selected($sort==='available')>অ্যাভেইলেবল আগে</option>
        </select>
        <label class="flex items-center gap-1.5 text-sm font-semibold"><input type="checkbox" name="hide_sold" value="1" @checked($hideSold) class="accent-[#2271b1] w-4 h-4"> বিক্রি হওয়া লুকান</label>
        <button class="bg-[#2271b1] text-white font-bold px-4 py-2 rounded-xl text-sm">খুঁজুন</button>
    </form>

    @if($products->isEmpty())
        <p class="text-stone-500 bg-white rounded-2xl p-8 text-center">এই ক্যাটাগরিতে কোনো শাড়ি পাওয়া যায়নি।</p>
    @endif
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 max-sm:gap-3">
        @foreach($products as $p) @include('shop.partials.product-card', ['p' => $p]) @endforeach
    </div>
    <div class="mt-6">{{ $products->links() }}</div>

    @include('shop.partials.order-box', ['category' => $category])
</div>
@endsection
@section('scripts')
<script>dataLayer.push({event:'view_item_list', ecommerce:{item_list_name:'{{ $category->name }}', items: @json($products->map(fn($p)=>['item_id'=>$p->code,'price'=>(float)$p->price])->values())}});</script>
@endsection
