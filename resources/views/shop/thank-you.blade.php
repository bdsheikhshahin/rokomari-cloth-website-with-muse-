@extends('layouts.app')
@section('title', 'ধন্যবাদ — রকমারি ক্লথ')
@section('content')
<div class="max-w-2xl mx-auto px-3 sm:px-6 py-10 text-center">
    <div class="bg-white rounded-3xl shadow p-8 fade-up">
        <p class="text-6xl mb-3">🎉</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold">অর্ডারটি সফল হয়েছে!</h1>
        <p class="text-stone-500 mt-2">আমরা শীঘ্রই ফোন করে আপনার অর্ডারটি কনফার্ম করব।</p>
        <div class="bg-rose-50 border border-rose-100 rounded-2xl p-4 mt-6 text-left">
            <p class="flex justify-between"><span class="text-stone-500">অর্ডার নম্বর</span><span class="font-extrabold">#{{ $order->id }}</span></p>
            <p class="flex justify-between mt-1"><span class="text-stone-500">নাম</span><span class="font-bold">{{ $order->customer_name }}</span></p>
            <p class="flex justify-between mt-1"><span class="text-stone-500">মোবাইল</span><span class="font-bold">{{ $order->phone }}</span></p>
            <p class="flex justify-between mt-1"><span class="text-stone-500">মোট</span><span class="font-extrabold text-rose-700">৳{{ number_format($order->total) }}</span></p>
        </div>
        <div class="text-left mt-4 space-y-2">
            @foreach($order->items as $item)
            <div class="flex justify-between text-sm border-b pb-2"><span>{{ $item->snapshot_code }} <span class="text-stone-500">× {{ $item->quantity }}</span></span><span class="font-bold">৳{{ number_format($item->snapshot_price * $item->quantity) }}</span></div>
            @endforeach
        </div>
        <a href="{{ url('/track?order_id='.$order->id.'&phone='.$order->phone) }}" class="inline-block mt-6 bg-rose-600 text-white font-bold px-6 py-3 rounded-full">📦 অর্ডার ট্র্যাক করুন</a>
        <a href="{{ url('/') }}" class="block mt-3 font-bold text-stone-600">আরও শাড়ি দেখুন →</a>
    </div>
</div>
@endsection
@if(!$staffMode)
@section('scripts')
<script>
dataLayer.push({event:'purchase', ecommerce:{transaction_id:'{{ $order->id }}', value:{{ (float)$order->total }}, currency:'BDT', items: @json($order->items->map(fn($i)=>['item_id'=>$i->snapshot_code,'price'=>(float)$i->snapshot_price,'quantity'=>$i->quantity])->values())}});
</script>
@endsection
@endif
