@extends('layouts.app')
@section('title', 'কার্ট — রকমারি ক্লথ')
@section('content')
<div class="max-w-3xl mx-auto px-3 sm:px-6 py-6">
    <h1 class="text-2xl font-extrabold mb-5">🛒 আপনার কার্ট</h1>
    @if($items->isEmpty())
        <div class="bg-white rounded-3xl shadow p-10 text-center">
            <p class="text-5xl mb-3">🛒</p>
            <p class="text-stone-500">কার্ট খালি। শাড়ি পছন্দ করে কার্টে যোগ করুন।</p>
            <a href="{{ url('/') }}" class="inline-block mt-4 bg-rose-600 text-white font-bold px-5 py-2.5 rounded-full">শাড়ি দেখুন →</a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($items as $item)
            <div class="bg-white rounded-3xl shadow p-3 flex gap-3 items-center">
                <img src="{{ $item->product->image_path ? asset('storage/'.$item->product->image_path) : '/images/placeholder.svg' }}" class="w-16 h-20 object-cover rounded-xl bg-stone-200" alt="">
                <div class="flex-1 min-w-0">
                    <p class="font-bold">{{ $item->product->code }}</p>
                    <p class="text-xs text-stone-500">{{ $item->product->category->name ?? '' }} · Lot {{ $item->product->lot_no }}</p>
                    <p class="font-bold text-rose-700">৳{{ number_format($item->product->price) }} × {{ $item->quantity }}</p>
                    @if($item->reservation)<p class="text-[11px] text-amber-700">⏳ রিজার্ভেশন: <span class="countdown" data-expires="{{ $item->reservation->expires_at }}"></span></p>@endif
                </div>
                <div class="flex items-center gap-1">
                    <button @click="changeQty({{ $item->product_id }}, {{ $item->quantity - 1 }})" class="w-8 h-8 rounded-full bg-stone-100 border font-bold">−</button>
                    <span class="w-6 text-center font-bold">{{ $item->quantity }}</span>
                    <button @click="changeQty({{ $item->product_id }}, {{ $item->quantity + 1 }})" class="w-8 h-8 rounded-full bg-stone-100 border font-bold">+</button>
                </div>
                <button @click="removeItem({{ $item->product_id }})" class="text-red-500 font-bold px-2">✕</button>
            </div>
            @endforeach
        </div>
        <div class="bg-white rounded-3xl shadow p-5 mt-4 space-y-2">
            <div class="flex justify-between"><span>সাবটোটাল</span><span class="font-bold">৳{{ number_format($totals['subtotal']) }}</span></div>
            <div class="flex justify-between text-sm text-stone-500"><span>ডেলিভারি চার্জ (ঢাকার ভিতরে)</span><span>৳{{ number_format($totals['delivery_charge']) }}</span></div>
            <div class="flex justify-between font-extrabold text-lg border-t pt-2"><span>মোট</span><span class="text-rose-700">৳{{ number_format($totals['total']) }}</span></div>
            <a href="{{ url('/checkout') }}" class="block text-center bg-rose-600 hover:bg-rose-700 text-white font-extrabold py-3.5 rounded-2xl shadow-lg">অর্ডার করুন →</a>
            <a href="{{ url('/') }}" class="block text-center font-bold text-stone-600 py-2">আরও শাড়ি যোগ করুন</a>
        </div>
    @endif
</div>
@endsection
