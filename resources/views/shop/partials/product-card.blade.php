@php
$img = $p->image_path ? asset('storage/'.$p->image_path) : '/images/placeholder.svg';
$rs = $p->reservation_status ?? null;
// Taken for THIS viewer: nothing left and it is not my own hold.
$rsTaken = $rs && !($rs['is_reserved_by_me'] ?? false) && ($rs['available'] ?? 1) <= 0;
$rsMine = $rs && ($rs['is_reserved_by_me'] ?? false);
$rsOthersExp = $rs['others_expires_at'] ?? null;
@endphp
<div class="product-card bg-white rounded-3xl overflow-hidden shadow hover:shadow-xl transition hover:-translate-y-1 fade-up" data-code="{{ $p->code }}" data-product-id="{{ $p->id }}">
    <div class="relative aspect-[3/4] bg-stone-200 overflow-hidden cursor-pointer" @click="viewer = {open:true, src:'{{ $img }}'}; dataLayer.push({event:'view_item', ecommerce:{items:[{item_id:'{{ $p->code }}', item_name:'{{ $p->category->name ?? '' }}', price:{{ (float)$p->price }} }]}})">
        <img src="{{ $img }}" onerror="this.onerror=null;this.src='/images/placeholder.svg';" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition duration-500" alt="{{ $p->code }}">
        @if($p->status !== 'available')
            <span class="absolute inset-0 bg-black/45 grid place-items-center"><span class="bg-red-600 text-white font-extrabold px-4 py-2 rounded-full rotate-[-6deg]">বিক্রি হয়ে গেছে</span></span>
        @endif
        <span class="rs-badge-others absolute inset-x-0 bottom-0 bg-amber-500/95 text-white text-xs font-bold px-2 py-1.5 text-center {{ $rsTaken ? '' : 'hidden' }}">🔒 আরেকজন কাস্টমার সিলেক্ট করেছেন @if($rsOthersExp)· <span class="countdown" data-expires="{{ $rsOthersExp }}"></span>@endif</span>
        <span class="rs-badge-mine absolute inset-x-0 bottom-0 bg-green-600/95 text-white text-xs font-bold px-2 py-1.5 text-center {{ $rsMine ? '' : 'hidden' }}">✓ আপনার কার্টে আছে</span>
        <span class="absolute top-2 left-2 bg-black/60 text-white text-xs font-bold px-2.5 py-1 rounded-full">{{ $p->code }}</span>
    </div>
    <div class="p-3">
        <div class="flex items-center justify-between">
            <span class="font-extrabold text-rose-700 text-lg">৳{{ number_format($p->price) }}</span>
            <span class="text-xs text-stone-500">{{ $p->lot_no }}</span>
        </div>
        @if($p->is_multi_stock && $p->stock_quantity > 1)
            <p class="text-xs text-green-700 font-semibold mt-0.5">{{ $p->stock_quantity }}টি স্টকে আছে</p>
        @endif
        @if($p->status === 'available')
        <button @click="addToCart({{ $p->id }}, 1, $event)" class="add-btn rs-add-btn mt-2 w-full bg-rose-600 hover:bg-rose-700 text-white font-extrabold py-2.5 rounded-2xl transition active:scale-95 {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">🛒 কার্টে যোগ করুন</button>
        <button disabled class="rs-reserved-btn mt-2 w-full bg-amber-100 text-amber-700 font-bold py-2.5 rounded-2xl {{ $rsTaken ? '' : 'hidden' }}">🔒 সিলেক্ট করা আছে</button>
        <button disabled class="rs-mine-btn mt-2 w-full bg-green-100 text-green-700 font-bold py-2.5 rounded-2xl {{ $rsMine ? '' : 'hidden' }}">✓ আপনার কার্টে আছে</button>
        @else
        <button disabled class="mt-2 w-full bg-stone-200 text-stone-500 font-bold py-2.5 rounded-2xl cursor-not-allowed">বিক্রি হয়ে গেছে</button>
        @endif
    </div>
</div>
