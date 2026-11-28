<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    /** Meta Catalog feed (XML) — same purpose as the old ?lcm_meta_catalog_feed=1 feed. */
    public function catalog(): Response
    {
        $products = Product::with('category')
            ->where('status', 'available')
            ->where(function ($q) {
                $q->where('is_multi_stock', 1)->orWhere('stock_quantity', '>', 0);
            })
            ->orderByDesc('id')->limit(5000)->get();

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"></rss>');
        $channel = $xml->addChild('channel');
        $channel->addChild('title', 'Rokomari Cloth — Catalog');
        $channel->addChild('link', url('/'));
        $channel->addChild('description', 'Live lot saree catalog');
        foreach ($products as $p) {
            $item = $channel->addChild('item');
            $item->addChild('g:id', 'rokomari-'.$p->id);
            $item->addChild('g:title', htmlspecialchars($p->category->name.' '.$p->code, ENT_XML1));
            $item->addChild('g:description', htmlspecialchars($p->category->name.' — Code '.$p->code, ENT_XML1));
            $item->addChild('g:link', url('/c/'.$p->category_id));
            $item->addChild('g:image_link', $p->image_path ? asset('storage/'.$p->image_path) : asset('images/placeholder.svg'));
            $item->addChild('g:price', number_format((float) $p->price, 2).' BDT');
            $item->addChild('g:availability', $p->stock_quantity > 0 ? 'in stock' : 'out of stock');
            $item->addChild('g:brand', 'Rokomari Cloth');
            $item->addChild('g:condition', 'new');
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
