@extends('layouts.app')
@section('title', 'রকমারি ক্লথ — লট শাড়ির রাজ্য')
@section('content')
<div class="max-w-[1180px] mx-auto px-4 py-[42px] pb-[90px] sm:px-4 max-sm:px-2.5 max-sm:py-5 max-sm:pb-20">
    <section class="bg-white border border-[#e5e5e5] rounded-2xl px-6 py-8 text-center mb-7 shadow-[0_4px_18px_rgba(0,0,0,0.05)] max-sm:px-3.5 max-sm:py-[22px] max-sm:rounded-xl">
        <h1 class="text-[32px] leading-[1.35] font-bold max-sm:text-[25px]">{{ \App\Models\Setting::get('home_heading', 'লট শাড়ির রাজ্যে আপনাকে স্বাগতম।') }}</h1>
        <p class="text-[17px] leading-[1.9] mt-3.5 max-w-[950px] mx-auto max-sm:text-[15px]">{{ \App\Models\Setting::get('home_intro', 'আপনার পছন্দ কিংবা দাম অনুযায়ী ক্যাটাগরি থেকে বেছে নিন আপনার পছন্দের শাড়ি। অর্ডার করতে শাড়ি পছন্দ করে ফর্ম ফিলাপ করুন কিংবা শাড়ির নম্বর গুলো এসএমএস বা ফোন করে জানিয়ে দিন।') }}
            @php $phoneText = \App\Models\Setting::get('home_phone_text', 'মোবাইল নম্বরঃ 01990758296 , 01783041131'); @endphp
            @if(trim($phoneText) !== '')<span class="block mt-3.5 text-lg font-bold">{{ $phoneText }}</span>@endif
        </p>
    </section>

    @if($categories->isEmpty())
        <div class="bg-white p-7 text-center rounded-xl border border-[#ddd]">এখনো কোনো ক্যাটাগরি পাওয়া যায়নি।</div>
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-[22px]">
            @foreach($categories as $cat)
            <a href="{{ url('/c/'.$cat->id) }}" class="group flex flex-col min-w-0 bg-white text-inherit no-underline border border-[#e2e6ea] rounded-[18px] overflow-hidden shadow-[0_5px_20px_rgba(15,23,42,0.07)] transition hover:-translate-y-1 hover:shadow-[0_12px_30px_rgba(15,23,42,0.12)] hover:border-[#cbd5e1]">
                <div class="w-full aspect-[4/5] bg-[#f8fafc] overflow-hidden">
                    @if($cat->cover)<img src="{{ asset('storage/'.$cat->cover) }}" onerror="this.onerror=null;this.src='/images/placeholder.svg';" loading="lazy" class="w-full h-full object-cover" alt="{{ $cat->name }}">
                    @else<div class="w-full h-full grid place-items-center text-base font-bold text-[#94a3b8]" style="background:linear-gradient(145deg,#f8fafc,#eef2f7)">No Image</div>@endif
                </div>
                <div class="px-3.5 py-4 pb-[18px] text-center flex flex-1 flex-col items-center max-sm:px-2 max-sm:py-3 max-sm:pb-3.5">
                    <h3 class="text-[21px] leading-[1.35] font-extrabold text-[#172033] mb-2 max-sm:text-base">{{ $cat->name }}</h3>
                    <p class="text-lg font-extrabold text-[#0b63ce] mb-2 max-sm:text-[15px]">
                        @if($cat->min_price && $cat->min_price == $cat->max_price) {{ number_format($cat->min_price) }} টাকা
                        @elseif($cat->min_price) {{ number_format($cat->min_price) }} টাকা থেকে
                        @else দাম দেখতে ক্লিক করুন
                        @endif
                    </p>
                    <span class="inline-flex items-center justify-center min-h-[26px] px-2.5 py-1 rounded-full text-[13px] font-bold max-sm:text-xs max-sm:px-2 max-sm:py-[3px] {{ $cat->available_count === 0 ? 'bg-[#fff1f2] text-[#be123c]' : 'bg-[#f1f5f9] text-[#64748b]' }}">
                        {{ $cat->available_count === 0 ? 'স্টক নেই' : $cat->available_count.' টি শাড়ি' }}
                    </span>
                </div>
            </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
