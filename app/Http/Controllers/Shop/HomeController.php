<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function ($c) {
                $c->available_count = Product::where('category_id', $c->id)->where('status', 'available')->count();
                $c->min_price = Product::where('category_id', $c->id)->where('status', 'available')->min('price');
                $c->max_price = Product::where('category_id', $c->id)->where('status', 'available')->max('price');
                $c->cover = Product::where('category_id', $c->id)->where('status', 'available')->whereNotNull('image_path')->orderByDesc('id')->value('image_path');
                return $c;
            })->filter(fn ($c) => $c->available_count > 0);

        return view('shop.home', compact('categories'));
    }
}
