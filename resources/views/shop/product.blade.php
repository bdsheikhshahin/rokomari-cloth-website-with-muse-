@extends('layouts.app')
@section('title', $product->code.' — রকমারি ক্লথ')
@section('content')
<div class="max-w-5xl mx-auto px-3 sm:px-6 py-6">
    <nav class="text-sm text-stone-500 mb-4"><a href="{{ url('/') }}" class="hover:text-[#0b63ce]">হোম</a> / <a href="{{ url('/c/'.$product->category_id) }}" class="hover:text-[#0b63ce]">{{ $product->category->name }}</a> / <span class="font-bold text-stone-700">{{ $product->code }}</span></nav>
    <div class="grid md:grid-cols-2 gap-6 bg-white rounded-3xl shadow p-4 sm:p-6" data-product-id="{{ $product->id }}">
        <div class="aspect-[3/4] bg-white rounded-2xl overflow-hidden cursor-pointer" @click="viewer = {open:true, src:'{{ $product->image_path ? asset('storage/'.$product->image_path) : '/images/placeholder.svg' }}'}">
            @if($product->image_path)<img src="{{ asset('storage/'.$product->image_path) }}" class="w-full h-full object-contain" alt="{{ $product->code }}">
            @else<div class="w-full h-full grid place-items-center text-7xl">🧵</div>@endif
        </div>
        <div>
            @php
            $rs = $product->reservation_status ?? null;
            $rsTaken = $rs && !($rs['is_reserved_by_me'] ?? false) && ($rs['available'] ?? 1) <= 0;
            $rsMine = $rs && ($rs['is_reserved_by_me'] ?? false);
            $rsOthersExp = $rs['others_expires_at'] ?? null;
            @endphp
            <p class="text-sm font-bold text-stone-500">{{ $product->category->name }} · Lot {{ $product->lot_no }}</p>
            <h1 class="text-3xl font-extrabold mt-1">শাড়ি নং: {{ $product->code }}</h1>
            <p class="text-3xl font-extrabold text-[#111] mt-3">৳{{ number_format($product->price) }}</p>
            <p class="rs-status-available mt-4 text-[#008a00] text-sm font-bold {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">🟢 অর্ডার করা যাবে</p>
            <p class="rs-status-reserved mt-4 bg-amber-50 border border-amber-200 text-amber-800 font-bold px-4 py-3 rounded-2xl {{ $rsTaken ? '' : 'hidden' }}">⏳ অন্য একজন পছন্দ করেছেন @if($rsOthersExp)· <span class="countdown" data-expires="{{ $rsOthersExp }}"></span> পর ছাড়া পেতে পারে @endif</p>
            <p class="rs-status-mine mt-4 bg-green-50 border border-green-200 text-green-800 font-bold px-4 py-3 rounded-2xl {{ $rsMine ? '' : 'hidden' }}">✓ এই শাড়িটি আপনার পছন্দের তালিকায় আছে।</p>
            @if($product->status === 'available')
            <div class="rs-buy-area flex items-center gap-3 mt-6 {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">
                @if($product->is_multi_stock)
                <div class="flex items-center gap-2 border rounded-full px-2 py-1" x-data="{qty:1}">
                    <button @click="qty = Math.max(1, qty-1)" class="w-8 h-8 font-bold">−</button>
                    <span x-text="qty" class="w-6 text-center font-bold"></span>
                    <button @click="qty = Math.min({{ $product->stock_quantity }}, qty+1)" class="w-8 h-8 font-bold">+</button>
                    <button @click="toggleSelect({{ $product->id }}, $event, qty)" class="rs-select-btn ml-2 bg-[#2271b1] hover:bg-[#1a5a8f] text-white font-extrabold px-5 py-2.5 rounded-full">❤️ এই শাড়িটি পছন্দ</button>
                </div>
                @else
                <button @click="toggleSelect({{ $product->id }}, $event)" class="rs-select-btn bg-[#2271b1] hover:bg-[#1a5a8f] text-white font-extrabold px-6 py-3 rounded-full shadow-lg transition active:scale-95">❤️ এই শাড়িটি পছন্দ</button>
                @endif
            </div>
            <button @click="toggleSelect({{ $product->id }}, $event)" class="rs-selected-btn mt-6 bg-[#008a00] text-white font-extrabold px-6 py-3 rounded-full {{ $rsMine ? '' : 'hidden' }}">✓ পছন্দের তালিকায় যোগ হয়েছে</button>
            <button disabled class="rs-reserved-btn mt-6 bg-[#f3f3f3] border border-[#c7c7c7] text-[#7a5a00] font-extrabold px-6 py-3 rounded-full {{ $rsTaken ? '' : 'hidden' }}">⏳ অন্য একজন পছন্দ করেছেন</button>
            <p class="text-sm text-amber-700 mt-3">⏳ পছন্দ করলে শাড়িটি আপনার জন্য রিজার্ভ থাকবে — সময় শেষ হলে আবার অ্যাভেইলেবল হয়ে যাবে।</p>
            @else
            <p class="mt-6 bg-red-50 text-red-700 font-bold px-4 py-3 rounded-2xl">❌ SOLD — এই শাড়িটি বিক্রি হয়ে গেছে।</p>
            @endif
            <div class="mt-6 flex gap-2">
                @if($product->category->messenger_url)<a href="{{ $product->category->messenger_url }}" target="_blank" class="text-sm font-bold bg-[#168AFF] text-white px-4 py-2 rounded-full">Messenger এ জানতে চাই</a>@endif
                @if($product->category->whatsapp_number)<a href="https://wa.me/88{{ ltrim($product->category->whatsapp_number,'0') }}" target="_blank" class="text-sm font-bold bg-[#25D366] text-white px-4 py-2 rounded-full">WhatsApp</a>@endif
            </div>
        </div>
    </div>

    @include('shop.partials.order-box', ['category' => $product->category, 'product' => $product])

    @if($related->isNotEmpty())
    <h2 class="text-xl font-extrabold mt-10 mb-4">আরও দেখুন</h2>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5 max-sm:gap-3">
        @foreach($related as $p) @include('shop.partials.product-card', ['p' => $p]) @endforeach
    </div>
    @endif
</div>
@endsection
@section('scripts')
<script>dataLayer.push({event:'view_item', ecommerce:{items:[{item_id:'{{ $product->code }}', item_name:'{{ $product->category->name }}', price:{{ (float)$product->price }} }]}});</script>
@endsection
