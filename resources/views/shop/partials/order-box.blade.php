{{--
    Live site-er "পছন্দ" box + inline order form — rokomarisharee.com-er
    catalog.php / category.php-er moto same to same. Category, lot ar
    product page — tin jaygatei ei partial-ta use hoy.
--}}
@php
$orderCategory = $category ?? ($product->category ?? null);
$needsAdvance = $orderCategory && (int) ($orderCategory->advance_delivery_required ?? 0) === 1;
$inDhaka = \App\Models\Setting::get('delivery_inside_dhaka', '80');
$outDhaka = \App\Models\Setting::get('delivery_outside_dhaka', '150');
$extraPer = \App\Models\Setting::get('delivery_extra_per_item', '10');
$extraAfter = \App\Models\Setting::get('delivery_extra_after', '6');
@endphp

{{-- Fixed bottom order box: selection thakle dekhay --}}
<div id="lcm-order-box" style="display:none" class="fixed left-[15px] right-[15px] bottom-3 mx-auto max-w-[760px] bg-white border border-[#ddd] rounded-[10px] shadow-[0_6px_24px_rgba(0,0,0,0.20)] z-[99990] px-3.5 py-3 max-sm:left-2 max-sm:right-2 max-sm:bottom-2 max-sm:px-2.5 max-sm:py-2.5">
    <strong>আপনার পছন্দের শাড়ি:</strong>
    <span id="lcm-selected-count" class="font-bold">0</span>
    <div id="lcm-selected-products" class="max-sm:max-h-[72px] max-sm:overflow-y-auto max-sm:overflow-x-hidden"></div>
    <button type="button" id="lcm-order-now" @click="showOrderForm()" class="mt-[15px] w-full text-base font-bold py-3 cursor-pointer border-0 rounded-[5px] bg-[#2271b1] text-white">🛍️ পছন্দের শাড়ি অর্ডার করুন</button>
    <div class="mt-2 text-center text-sm leading-[1.5] text-[#555]">নাম, মোবাইল ও ঠিকানা দিলেই অর্ডার হবে</div>
</div>

{{-- Inline order form: order-now chaple dekhay, eki page-e order hoy --}}
<div id="lcm-order-form" @if($errors->any()) style="display:block" @else style="display:none" @endif class="mt-[30px] w-full max-w-full p-5 border border-[#ddd] bg-white rounded-lg max-sm:p-3.5">
    <h2 class="text-xl font-bold mb-4">Order Information</h2>

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm font-semibold">
        @foreach($errors->all() as $e)<p>• {{ $e }}</p>@endforeach
    </div>
    @endif

    <form method="POST" action="{{ url('/checkout') }}" @submit="return validateInlineOrder($event)">
        @csrf
        <div class="mb-4">
            <label class="block font-bold text-sm mb-1">আপনার নামঃ</label>
            <input type="text" name="customer_name" required value="{{ old('customer_name') }}" oninvalid="this.setCustomValidity('আপনার নাম দিন।')" oninput="this.setCustomValidity('')" class="w-full border border-[#ddd] rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        </div>
        <div class="mb-4">
            <label class="block font-bold text-sm mb-1">আপনার ফোন নাম্বারঃ</label>
            <input type="tel" name="phone" inputmode="numeric" minlength="11" pattern="[0-9]{11,}" title="কমপক্ষে ১১ ডিজিটের সঠিক ফোন নম্বর দিন" required value="{{ old('phone') }}" oninput="this.value=this.value.replace(/[^0-9]/g,'');" @blur="lookupCustomer($event.target.value)" class="w-full border border-[#ddd] rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        </div>
        <div class="mb-4">
            <label class="block font-bold text-sm mb-1">আপনার ফেসবুক আইডির নামঃ</label>
            <input type="text" name="customer_facebook" placeholder="Facebook ID-এর নাম" required value="{{ old('customer_facebook') }}" oninvalid="this.setCustomValidity('আপনার ফেসবুকের আইডির নাম দিন।')" oninput="this.setCustomValidity('')" class="w-full border border-[#ddd] rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        </div>
        <div class="mb-4">
            <label class="block font-bold text-sm mb-1">আপনার সম্পূর্ণ ঠিকানা, থানা, জেলা, গ্রাম</label>
            <textarea name="address" id="address-input" rows="4" required oninvalid="this.setCustomValidity('আপনার সম্পূর্ণ ঠিকানা দিন।')" oninput="this.setCustomValidity('')" class="w-full border border-[#ddd] rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#2271b1]">{{ old('address') }}</textarea>
        </div>

        @if($needsAdvance)
        <div class="mb-4 rounded-lg p-3.5" style="background:#fff7e6;border:1px solid #f0b849">
            <strong class="block mb-2">⚠ এই Live Catalog-এর কিছু category-তে ডেলিভারি চার্জ অগ্রিম পরিশোধ করতে হয়</strong>
            <div class="leading-[1.7] text-sm">
                ঢাকা সিটির ভিতরে: <strong>৳{{ $inDhaka }}</strong><br>
                ঢাকা সিটির বাইরে: <strong>৳{{ $outDhaka }}</strong><br>
                {{ $extraAfter }}টির বেশি শাড়ি হলে অতিরিক্ত প্রতিটি শাড়ির জন্য <strong>৳{{ $extraPer }}</strong> যোগ হবে।
            </div>
            <label class="block mt-3.5 cursor-pointer">
                <input type="checkbox" name="advance_delivery_ack" value="1" class="lcm-advance-confirm-input" style="position:absolute;opacity:0;pointer-events:none">
                <span class="lcm-advance-confirm-button block w-full px-4 py-3 text-center rounded-lg bg-white text-[#7a4b00] text-[17px] font-bold" style="border:2px solid #d99a21;transition:.18s ease">✓ হ্যাঁ, আমি বুঝেছি</span>
            </label>
            <div class="lcm-advance-confirm-error hidden mt-2 px-2.5 py-2 rounded-md bg-[#fff0f0] text-[#b32d2e] font-bold text-sm">অর্ডার নিশ্চিত করতে আগে “হ্যাঁ, আমি বুঝেছি” বাটনে চাপুন।</div>
            <style>
                .lcm-advance-confirm-input:checked + .lcm-advance-confirm-button { background:#008a20 !important; border-color:#008a20 !important; color:#fff !important; box-shadow:0 4px 12px rgba(0,138,32,.18); }
                .lcm-advance-confirm-input:focus + .lcm-advance-confirm-button { outline:3px solid rgba(34,113,177,.2); outline-offset:2px; }
            </style>
        </div>
        @endif

        <div class="mb-4 rounded-lg px-3.5 py-3" style="background:#f7fbff;border:1px solid #dbeafe">
            <strong>ডেলিভারি চার্জ ঠিকানা থেকে অটোমেটিক হিসাব হবে</strong>
            <small class="block mt-1.5 text-[#666] leading-[1.6]">১–{{ $extraAfter }}টি শাড়ি: ঢাকা সিটি ৳{{ $inDhaka }}, অন্যান্য এলাকা ৳{{ $outDhaka }}। {{ $extraAfter }}টির বেশি হলে অতিরিক্ত প্রতিটি শাড়ির জন্য ৳{{ $extraPer }} যোগ হবে।</small>
        </div>

        <button type="submit" class="w-full bg-[#2271b1] hover:bg-[#1a5a8f] text-white font-extrabold text-lg py-3 rounded-[5px] cursor-pointer">Confirm Order</button>
    </form>
</div>
