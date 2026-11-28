@extends('layouts.app')
@section('title', 'রকমারি ক্লথ — লট শাড়ির রাজ্য')
@section('content')
<section class="bg-gradient-to-br from-rose-600 via-rose-500 to-orange-500 text-white">
    <div class="max-w-7xl mx-auto px-4 py-10 sm:py-14 text-center fade-up">
        <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight">{{ \App\Models\Setting::get('home_heading', 'লট শাড়ির রাজ্যে আপনাকে স্বাগতম।') }}</h1>
        <p class="mt-3 text-white/90 max-w-2xl mx-auto">{{ \App\Models\Setting::get('home_intro', 'আপনার পছন্দ কিংবা দাম অনুযায়ী ক্যাটাগরি থেকে বেছে নিন আপনার পছন্দের শাড়ি।') }}</p>
        <p class="mt-2 font-bold">{{ \App\Models\Setting::get('home_phone_text', 'মোবাইল নম্বরঃ 01990758296') }}</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-3 sm:px-6 py-8">
    <h2 class="text-xl font-extrabold mb-5">🛍️ ক্যাটাগরি থেকে বেছে নিন</h2>
    @if($categories->isEmpty())
        <p class="text-stone-500 bg-white rounded-2xl p-8 text-center">এখনো কোনো ক্যাটাগরি পাওয়া যায়নি।</p>
    @endif
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach($categories as $cat)
        <a href="{{ url('/c/'.$cat->id) }}" class="group bg-white rounded-3xl overflow-hidden shadow hover:shadow-xl transition hover:-translate-y-1 fade-up">
            <div class="aspect-[4/3] bg-stone-200 overflow-hidden">
                @if($cat->cover)<img src="{{ asset('storage/'.$cat->cover) }}" onerror="this.onerror=null;this.src='/images/placeholder.svg';" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" alt="{{ $cat->name }}">
                @else<div class="w-full h-full grid place-items-center text-5xl">🧵</div>@endif
            </div>
            <div class="p-4">
                <h3 class="font-extrabold">{{ $cat->name }}</h3>
                <p class="text-sm text-stone-500">{{ $cat->available_count }}টি শাড়ি</p>
                <p class="mt-1 font-bold text-rose-700">
                    @if($cat->min_price && $cat->min_price == $cat->max_price) ৳{{ number_format($cat->min_price) }}
                    @elseif($cat->min_price) ৳{{ number_format($cat->min_price) }} থেকে
                    @endif
                </p>
                <span class="inline-block mt-2 text-sm font-bold text-white bg-rose-600 px-3 py-1.5 rounded-full">দেখুন →</span>
            </div>
        </a>
        @endforeach
    </div>
</section>
@endsection
