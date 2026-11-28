<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(CartService $cart)
    {
        $items = $this->normalize($cart->items());
        $totals = $cart->totals();
        return view('shop.cart', compact('items', 'totals'));
    }

    /** Attach Eloquent product (+category) and reservation to CartService rows. */
    protected function normalize($rows)
    {
        $ids = $rows->pluck('product_id')->all();
        $products = Product::with('category')->whereIn('id', $ids)->get()->keyBy('id');
        $resIds = $rows->pluck('reservation_id')->filter()->all();
        $reservations = \App\Models\Reservation::whereIn('id', $resIds)->get()->keyBy('id');
        return $rows->map(function ($row) use ($products, $reservations) {
            $row->product = $products->get($row->product_id);
            $row->reservation = $row->reservation_id ? $reservations->get($row->reservation_id) : null;
            return $row;
        });
    }

    public function add(Request $request, CartService $cart)
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);
        $qty = max(1, (int) $request->input('quantity', 1));
        $result = $cart->add((int) $request->product_id, $qty);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result + ['cart' => $this->summary($cart)]);
        }
        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function update(Request $request, CartService $cart)
    {
        $request->validate(['product_id' => 'required|integer', 'quantity' => 'required|integer|min:0']);
        $result = $cart->updateQty((int) $request->product_id, (int) $request->quantity);
        return response()->json($result + ['cart' => $this->summary($cart)]);
    }

    public function remove(Request $request, CartService $cart)
    {
        $request->validate(['product_id' => 'required|integer']);
        $result = $cart->remove((int) $request->product_id);
        return response()->json($result + ['cart' => $this->summary($cart)]);
    }

    public function summaryJson(CartService $cart)
    {
        return response()->json(['cart' => $this->summary($cart)]);
    }

    protected function summary(CartService $cart): array
    {
        $totals = $cart->totals();
        $items = $this->normalize($cart->items());
        return [
            'count' => $totals['items_count'] ?? $items->sum('quantity'),
            'subtotal' => $totals['subtotal'],
            'delivery_charge' => $totals['delivery_charge'],
            'total' => $totals['total'],
            'items' => $items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'code' => $i->product_code,
                'price' => (float) $i->product_price,
                'quantity' => $i->quantity,
                'image' => $i->product_image_path ? asset('storage/'.$i->product_image_path) : '',
                'category' => $i->product->category->name ?? '',
                'expires_at' => $i->reservation ? (string) $i->reservation->expires_at : null,
            ])->values(),
        ];
    }
}
