@php
$img = $p->image_path ? asset('storage/'.$p->image_path) : '/images/placeholder.svg';
$rs = $p->reservation_status ?? null;
// Taken for THIS viewer: nothing left and it is not my own hold.
$rsTaken = $rs && !($rs['is_reserved_by_me'] ?? false) && ($rs['available'] ?? 1) <= 0;
$rsMine = $rs && ($rs['is_reserved_by_me'] ?? false);
@endphp
<div class="product-card bg-white border border-[#ddd] rounded-lg p-2.5" data-code="{{ $p->code }}" data-product-id="{{ $p->id }}">
    <img src="{{ $img }}" onerror="this.onerror=null;this.src='/images/placeholder.svg';" loading="lazy" class="lcm-product-image w-full aspect-[3/4] object-contain bg-white rounded-md block cursor-zoom-in" @click="viewer = {open:true, src:'{{ $img }}'}; dataLayer.push({event:'view_item', ecommerce:{items:[{item_id:'{{ $p->code }}', item_name:'{{ $p->category->name ?? '' }}', price:{{ (float)$p->price }} }]}})" alt="{{ $p->code }}">

    <div class="text-center text-base font-bold text-[#111] my-2">৳{{ number_format($p->price) }}</div>

    <h3 class="text-base my-2.5">শাড়ি নং: {{ $p->code }}</h3>

    @if($p->status !== 'available')
        <div class="text-[#d63638] font-bold mb-2.5">❌ SOLD</div>
    @else
        <div class="rs-status-available text-[#008a00] text-sm font-bold mb-2.5 {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">🟢 অর্ডার করা যাবে</div>
        <div class="rs-status-reserved text-[#996800] text-sm font-bold mb-2.5 {{ $rsTaken ? '' : 'hidden' }}">⏳ অন্য একজন পছন্দ করেছেন</div>
        <div class="rs-status-mine text-[#008a00] text-sm font-bold mb-2.5 {{ $rsMine ? '' : 'hidden' }}">✓ পছন্দের তালিকায় যোগ হয়েছে</div>
        @if($p->is_multi_stock && $p->stock_quantity > 1)
        <select class="rs-qty w-full my-2 p-1.5 rounded-md border border-[#ddd] text-sm {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">
            @for($q = 1; $q <= $p->stock_quantity; $q++)<option value="{{ $q }}">{{ $q }} টি</option>@endfor
        </select>
        @endif
        <button type="button" @click="toggleSelect({{ $p->id }}, $event)" class="rs-select-btn w-full text-sm py-2.5 border border-[#2271b1] bg-[#2271b1] text-white rounded-[5px] cursor-pointer {{ ($rsTaken || $rsMine) ? 'hidden' : '' }}">❤️ এই শাড়িটি পছন্দ</button>
        <button type="button" @click="toggleSelect({{ $p->id }}, $event)" class="rs-selected-btn w-full text-sm py-2.5 border border-[#008a00] bg-[#008a00] text-white rounded-[5px] cursor-pointer {{ $rsMine ? '' : 'hidden' }}">✓ পছন্দের তালিকায় যোগ হয়েছে</button>
        <button type="button" disabled class="rs-reserved-btn w-full text-sm py-2.5 border border-[#c7c7c7] bg-[#f3f3f3] text-[#7a5a00] rounded-[5px] cursor-not-allowed {{ $rsTaken ? '' : 'hidden' }}">⏳ অন্য একজন পছন্দ করেছেন</button>
    @endif
</div>
