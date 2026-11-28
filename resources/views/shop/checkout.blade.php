@extends('layouts.app')
@section('title', 'চেকআউট — রকমারি ক্লথ')
@section('content')
<div class="max-w-3xl mx-auto px-3 sm:px-6 py-6">
    <h1 class="text-2xl font-extrabold mb-1">অর্ডার ফর্ম</h1>
    <p class="text-stone-500 text-sm mb-5">ফর্মটি পূরণ করুন — আমরা ফোন করে কনফার্ম করব।</p>

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-4 mb-4 text-sm font-semibold">
        @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
    </div>
    @endif

    <div class="bg-white rounded-3xl shadow p-4 mb-4">
        <h2 class="font-extrabold mb-3">আপনার শাড়ি ({{ $items->count() }}টি)</h2>
        @foreach($items as $item)
        <div class="flex justify-between py-2 border-b last:border-0 text-sm">
            <span>{{ $item->product->code }} <span class="text-stone-500">× {{ $item->quantity }}</span></span>
            <span class="font-bold">৳{{ number_format($item->product->price * $item->quantity) }}</span>
        </div>
        @endforeach
        <div class="flex justify-between pt-3 font-extrabold text-lg"><span>মোট (ডেলিভারি সহ)</span><span class="text-[#0b63ce]">৳{{ number_format($totals['total']) }}</span></div>
    </div>

    <form method="POST" action="{{ url('/checkout') }}" class="bg-white rounded-3xl shadow p-5 space-y-4" x-data="{area:'inside_dhaka'}">
        @csrf
        <div>
            <label class="font-bold text-sm">আপনার নাম *</label>
            <input name="customer_name" required value="{{ old('customer_name') }}" class="mt-1 w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#2271b1]" placeholder="যেমন: ফাতেমা বেগম">
        </div>
        <div>
            <label class="font-bold text-sm">মোবাইল নম্বর *</label>
            <input name="phone" id="phone-input" required inputmode="numeric" value="{{ old('phone') }}" @blur="lookupCustomer($event.target.value)" class="mt-1 w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#2271b1]" placeholder="01XXXXXXXXX">
            <p class="text-xs text-stone-500 mt-1">আগে অর্ডার করে থাকলে নম্বর দিলেই নাম-ঠিকানা ভরে যাবে।</p>
        </div>
        <div>
            <label class="font-bold text-sm">আপনার ফেসবুক আইডির নামঃ *</label>
            <input name="customer_facebook" required value="{{ old('customer_facebook') }}" placeholder="Facebook ID-এর নাম" oninvalid="this.setCustomValidity('আপনার ফেসবুকের আইডির নাম দিন।')" oninput="this.setCustomValidity('')" class="mt-1 w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        </div>
        <div>
            <label class="font-bold text-sm">সম্পূর্ণ ঠিকানা *</label>
            <textarea name="address" id="address-input" required rows="3" class="mt-1 w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#2271b1]" placeholder="বাসা/হোল্ডিং, রোড, এলাকা, থানা, জেলা">{{ old('address') }}</textarea>
        </div>
        <div>
            <label class="font-bold text-sm">ডেলিভারি এলাকা *</label>
            <div class="grid grid-cols-2 gap-2 mt-1">
                <label class="border rounded-2xl p-3 flex items-center gap-2 cursor-pointer has-[:checked]:border-[#2271b1] has-[:checked]:bg-[#f7fbff]"><input type="radio" name="delivery_area" value="inside_dhaka" checked class="accent-[#2271b1]"> ঢাকার ভিতরে <span class="ml-auto font-bold">৳{{ \App\Models\Setting::get('delivery_inside_dhaka', '80') }}</span></label>
                <label class="border rounded-2xl p-3 flex items-center gap-2 cursor-pointer has-[:checked]:border-[#2271b1] has-[:checked]:bg-[#f7fbff]"><input type="radio" name="delivery_area" value="outside_dhaka" class="accent-[#2271b1]"> ঢাকার বাইরে <span class="ml-auto font-bold">৳{{ \App\Models\Setting::get('delivery_outside_dhaka', '150') }}</span></label>
            </div>
            <p class="text-xs text-stone-500 mt-2">৬টির বেশি শাড়ি হলে অতিরিক্ত প্রতিটি শাড়ির জন্য ৳{{ \App\Models\Setting::get('delivery_extra_per_item', '10') }} যোগ হবে।</p>
        </div>
        <div>
            <label class="font-bold text-sm">নোট (ঐচ্ছিক)</label>
            <input name="note" value="{{ old('note') }}" class="mt-1 w-full border border-stone-200 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-[#2271b1]" placeholder="কোনো বিশেষ নির্দেশনা থাকলে লিখুন">
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4">
            <p class="font-bold text-sm">অগ্রিম পেমেন্ট (যদি প্রযোজ্য হয়)</p>
            <p class="text-xs text-stone-600 mt-1">কিছু ক্যাটাগরিতে ডেলিভারি চার্জ অগ্রিম দিতে হয়। টাকা পাঠিয়ে শেষ ৪ সংখ্যা দিন।</p>
            <input name="advance_payment_last4" inputmode="numeric" maxlength="4" value="{{ old('advance_payment_last4') }}" class="mt-2 w-32 border border-stone-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#2271b1]" placeholder="শেষ ৪ ডিজিট">
        </div>
        @if($staffMode)
        <div class="bg-stone-900 text-white rounded-2xl p-4 text-sm font-bold">🧑‍💼 Staff-assisted order — এই অর্ডারে কোনো মার্কেটিং ট্র্যাকিং যাবে না।</div>
        @endif
        <button type="submit" class="w-full bg-[#2271b1] hover:bg-[#1a5a8f] text-white font-extrabold text-lg py-4 rounded-2xl shadow-lg transition active:scale-[0.99]">✅ অর্ডার কনফার্ম করুন</button>
        <p class="text-center text-xs text-stone-500">অর্ডার করার পর আমরা ফোনে কনফার্ম করব। ক্যাশ অন ডেলিভারি উপলব্ধ।</p>
    </form>
</div>
@endsection
