@extends('layouts.app')
@section('title', 'অর্ডার ট্র্যাক — রকমারি ক্লথ')
@section('content')
<div class="max-w-2xl mx-auto px-3 sm:px-6 py-8">
    <h1 class="text-2xl font-extrabold mb-1">📦 অর্ডার ট্র্যাক করুন</h1>
    <p class="text-stone-500 text-sm mb-5">অর্ডার নম্বর আর মোবাইল নম্বর দিন।</p>
    <form method="GET" action="{{ url('/track') }}" class="bg-white rounded-3xl shadow p-5 space-y-3">
        <input name="order_id" required inputmode="numeric" value="{{ request('order_id') }}" placeholder="অর্ডার নম্বর (যেমন 12)" class="w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-rose-400">
        <input name="phone" required inputmode="numeric" value="{{ request('phone') }}" placeholder="মোবাইল নম্বর (01XXXXXXXXX)" class="w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-rose-400">
        <button class="w-full bg-rose-600 text-white font-extrabold py-3 rounded-2xl">ট্র্যাক করুন</button>
    </form>

    @if(!empty($notFound))
    <p class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-4 mt-4 font-semibold">এই নম্বর দিয়ে কোনো অর্ডার পাওয়া যায়নি। নম্বরটি আবার দেখে নিন।</p>
    @endif

    @if(!empty($order))
    @php
    $steps = ['pending' => 'অর্ডার পেয়েছি', 'confirmed' => 'কনফার্ম হয়েছে', 'booked' => 'কুরিয়ারে দিয়েছি', 'delivered' => 'ডেলিভারি হয়েছে'];
    $stage = $order->status === 'cancelled' ? 'cancelled' : ($order->steadfast_status === 'delivered' || $order->steadfast_status === 'delivered_approval_pending' ? 'delivered' : (($order->courier_status === 'booked' || $order->steadfast_consignment_id) ? 'booked' : ($order->status === 'confirmed' ? 'confirmed' : 'pending')));
    $orderStages = ['pending','confirmed','booked','delivered'];
    $idx = array_search($stage, $orderStages);
    @endphp
    <div class="bg-white rounded-3xl shadow p-5 mt-5">
        <div class="flex justify-between items-center"><h2 class="font-extrabold text-lg">অর্ডার #{{ $order->id }}</h2><span class="text-sm font-bold px-3 py-1 rounded-full {{ $order->status==='cancelled' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">{{ $order->status === 'cancelled' ? 'বাতিল' : ($order->status === 'confirmed' ? 'কনফার্মড' : 'পেন্ডিং') }}</span></div>
        <p class="text-sm text-stone-500 mt-1">{{ $order->customer_name }} · ৳{{ number_format($order->total) }} · {{ $order->created_at->format('d M Y, h:i A') }}</p>
        @if($order->status !== 'cancelled')
        <div class="mt-5 space-y-0">
            @foreach($orderStages as $i => $s)
            <div class="flex gap-3">
                <div class="flex flex-col items-center"><span class="w-6 h-6 rounded-full grid place-items-center text-xs font-bold {{ $i <= $idx ? 'bg-rose-600 text-white' : 'bg-stone-200 text-stone-500' }}">{{ $i <= $idx ? '✓' : $i+1 }}</span>@if($i < 3)<span class="w-0.5 h-8 {{ $i < $idx ? 'bg-rose-600' : 'bg-stone-200' }}"></span>@endif</div>
                <p class="pt-0.5 font-bold {{ $i <= $idx ? '' : 'text-stone-400' }}">{{ $steps[$s] }}</p>
            </div>
            @endforeach
        </div>
        @endif
        @if($order->steadfast_tracking_code)
        <p class="mt-4 text-sm">কুরিয়ার ট্র্যাকিং কোড: <span class="font-bold">{{ $order->steadfast_tracking_code }}</span></p>
        <a href="https://steadfast.com.bd/t/{{ $order->steadfast_tracking_code }}" target="_blank" class="inline-block mt-2 text-sm font-bold text-white bg-stone-900 px-4 py-2 rounded-full">Steadfast এ ট্র্যাক করুন →</a>
        @endif
        <div class="mt-4 border-t pt-3 space-y-1 text-sm">
            @foreach($order->items as $item)<p class="flex justify-between"><span>{{ $item->snapshot_code }} × {{ $item->quantity }}</span><span class="font-bold">৳{{ number_format($item->snapshot_price * $item->quantity) }}</span></p>@endforeach
        </div>
    </div>
    @endif
</div>
@endsection
