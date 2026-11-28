<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'রকমারি ক্লথ — লট শাড়ির রাজ্য')</title>
<meta name="description" content="লাইভ লট শাড়ি — এক পিস করে, কোড দিয়ে অর্ডার করুন।">
@php $gtmId = \App\Models\Setting::get('gtm_id', env('GTM_ID', '')); @endphp
@if($gtmId)
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
@endif
<script>window.dataLayer = window.dataLayer || [];</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f5f5f5] text-[#222] antialiased" x-data="cartStore()" x-init="initCart()">
@if($gtmId)
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif

{{-- Staff-assisted order mode banner --}}
@if(request()->cookie('lcm_staff_order_mode') === '1' && auth()->check())
<div class="fixed left-3 bottom-3 z-[9999] bg-stone-900 text-white text-sm px-4 py-3 rounded-xl shadow-lg flex items-center gap-3">
    <span>🧑‍💼 Staff Customer Order Mode</span>
    <a href="{{ route('admin.staff-exit') }}" class="bg-red-600 px-3 py-1 rounded-lg font-semibold">Exit</a>
</div>
@endif

<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-[#e5e5e5] shadow-sm">
    <div class="max-w-[1180px] mx-auto px-3 sm:px-4 flex items-center gap-3 h-16">
        <a href="{{ url('/') }}" class="flex items-center gap-2 shrink-0">
            <span class="w-10 h-10 rounded-xl bg-[#2271b1] text-white grid place-items-center text-xl font-bold">র</span>
            <span class="leading-tight">
                <span class="block font-extrabold text-lg text-[#172033]">রকমারি ক্লথ</span>
                <span class="block text-[11px] text-stone-500 -mt-0.5">লট শাড়ির রাজ্য</span>
            </span>
        </a>
        <form action="{{ url('/') }}" method="GET" class="hidden md:flex flex-1 max-w-md mx-auto">
            <input name="q" value="{{ request('q') }}" placeholder="শাড়ির কোড দিয়ে খুঁজুন (যেমন TAN-001)" class="w-full rounded-full border border-stone-200 bg-stone-50 px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#2271b1]">
        </form>
        <div class="flex-1 md:hidden"></div>
        <a href="{{ url('/track') }}" class="hidden sm:block text-sm font-semibold text-stone-600 hover:text-[#0b63ce] px-2">অর্ডার ট্র্যাক</a>
        <a href="{{ url('/cart') }}" class="relative flex items-center gap-2 bg-[#2271b1] hover:bg-[#1a5a8f] text-white font-bold px-4 py-2.5 rounded-full shadow transition active:scale-95">
            🛍️ পছন্দের তালিকা
            <span x-show="cart.count > 0" x-text="cart.count" class="absolute -top-2 -right-2 bg-amber-400 text-stone-900 text-xs font-extrabold w-6 h-6 rounded-full grid place-items-center shadow animate-bounce-subtle"></span>
        </a>
    </div>
</header>

<main class="min-h-[70vh]">@yield('content')</main>

{{-- Image viewer (click a saree photo to zoom, same as the live site) --}}
<div x-show="viewer.open" class="fixed inset-0 z-[60] bg-black/90 flex items-center justify-center p-4" @click="viewer.open = false" x-cloak>
    <img :src="viewer.src" class="max-h-[88vh] max-w-full rounded-xl shadow-2xl viewer-in" alt="শাড়ি">
    <button class="absolute top-4 right-4 text-white text-3xl bg-white/10 w-11 h-11 rounded-full">×</button>
</div>

{{-- Help + contact floats — they ride above the fixed order box when it is shown --}}
@php
$helpEnabled = \App\Models\Setting::get('help_enabled', '1') === '1';
$messenger = \App\Models\Setting::get('messenger_url', 'https://www.facebook.com/rokomaricolor');
$wa = \App\Models\Setting::get('whatsapp_number', '01990758296');
@endphp
@if($helpEnabled)
<button @click="helpOpen = true" :style="orderBoxVisible ? 'bottom:' + (orderBoxHeight + 16) + 'px' : ''" class="fixed left-3 bottom-5 z-40 bg-white shadow-xl border rounded-full px-4 py-3 font-bold text-sm flex items-center gap-2 hover:-translate-y-0.5 transition">🎥 সহায়তা</button>
<div x-show="helpOpen" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" x-cloak>
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl" @click.away="helpOpen = false">
        <div class="flex justify-between items-center mb-4"><h3 class="font-extrabold text-lg">কী জানতে চান?</h3><button @click="helpOpen = false" class="text-2xl leading-none">×</button></div>
        <a href="{{ \App\Models\Setting::get('help_order_video', '') }}" target="_blank" rel="noopener" class="block bg-stone-50 border rounded-2xl p-4 mb-3 font-bold">🎥 কিভাবে অর্ডার করবেন?</a>
        <div class="bg-stone-50 border rounded-2xl p-4 text-sm leading-relaxed whitespace-pre-line">{{ \App\Models\Setting::get('help_product_text', 'শাড়ি পছন্দ করে পছন্দের তালিকায় যোগ করুন, তারপর অর্ডার ফর্ম পূরণ করুন।') }}</div>
    </div>
</div>
@endif
<div class="fixed right-3 bottom-5 z-40 flex flex-col gap-2" :style="orderBoxVisible ? 'bottom:' + (orderBoxHeight + 16) + 'px' : ''">
    @if($messenger)<a href="{{ $messenger }}" target="_blank" rel="noopener" class="w-12 h-12 rounded-full bg-[#168AFF] text-white grid place-items-center shadow-lg text-xl" title="Messenger">💬</a>@endif
    @if($wa)<a href="https://wa.me/88{{ ltrim($wa, '0') }}" target="_blank" rel="noopener" class="w-12 h-12 rounded-full bg-[#25D366] text-white grid place-items-center shadow-lg text-xl" title="WhatsApp">📱</a>@endif
</div>

<footer class="bg-stone-900 text-stone-300 mt-16">
    <div class="max-w-[1180px] mx-auto px-4 py-10 grid sm:grid-cols-3 gap-8 text-sm">
        <div><p class="text-white font-extrabold text-lg mb-2">রকমারি ক্লথ</p><p>{{ \App\Models\Setting::get('home_intro', 'লট শাড়ির রাজ্যে আপনাকে স্বাগতম।') }}</p></div>
        <div><p class="text-white font-bold mb-2">যোগাযোগ</p><p>{{ \App\Models\Setting::get('home_phone_text', 'মোবাইল: 01990758296') }}</p><p class="mt-1"><a href="{{ url('/track') }}" class="underline">অর্ডার ট্র্যাক করুন</a></p></div>
        <div><p class="text-white font-bold mb-2">ডেলিভারি</p><p>ঢাকার ভিতরে ৳{{ \App\Models\Setting::get('delivery_inside_dhaka', '80') }} · ঢাকার বাইরে ৳{{ \App\Models\Setting::get('delivery_outside_dhaka', '150') }}</p><p class="mt-1">৬টির বেশি শাড়ি হলে অতিরিক্ত প্রতিটি শাড়ির জন্য ৳{{ \App\Models\Setting::get('delivery_extra_per_item', '10') }} যোগ হবে।</p><p class="mt-1">ক্যাশ অন ডেলিভারি উপলব্ধ</p></div>
    </div>
    <p class="text-center text-xs pb-6 text-stone-500">© {{ date('Y') }} রকমারি ক্লথ — সর্বস্বত্ব সংরক্ষিত</p>
</footer>

@if(session('success'))<div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4000)" class="fixed top-20 left-1/2 -translate-x-1/2 z-[70] bg-green-600 text-white font-bold px-5 py-3 rounded-full shadow-xl">{{ session('success') }}</div>@endif
@if(session('error'))<div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,5000)" class="fixed top-20 left-1/2 -translate-x-1/2 z-[70] bg-red-600 text-white font-bold px-5 py-3 rounded-full shadow-xl">{{ session('error') }}</div>@endif
@yield('scripts')
</body>
</html>
