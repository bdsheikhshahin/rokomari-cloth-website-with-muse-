<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Lot;
use App\Models\Product;
use App\Services\ReservationService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function category(Request $request, $id)
    {
        $category = Category::where('status', 1)->findOrFail($id);
        return $this->renderCategory($request, $category);
    }

    public function categoryBySlug(Request $request, $slug)
    {
        $category = Category::where('status', 1)->where('slug', $slug)->firstOrFail();
        return $this->renderCategory($request, $category);
    }

    protected function renderCategory(Request $request, Category $category)
    {
        $sort = $request->get('sort', 'newest'); // newest | code | available
        $q = $request->get('q', '');
        $hideSold = $request->boolean('hide_sold');

        $query = Product::where('category_id', $category->id)->where('status', '!=', 'hidden');
        if ($q !== '') {
            $query->where('code', 'like', '%'.$q.'%');
        }
        if ($hideSold) {
            $query->where('status', 'available');
        }
        match ($sort) {
            'code' => $query->orderBy('code'),
            'available' => $query->orderByRaw("CASE WHEN status='available' THEN 0 ELSE 1 END")->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };
        $products = $query->paginate(48)->withQueryString();
        $lots = Lot::where('category_id', $category->id)->orderByDesc('lot_no')->get();
        $this->attachReservationStatus($request, $products);

        return view('shop.category', compact('category', 'products', 'lots', 'sort', 'q', 'hideSold'));
    }

    public function lot(Request $request, $lotNo)
    {
        $lot = Lot::where('lot_no', $lotNo)->where('status', 'published')->firstOrFail();
        $category = $lot->category;
        $sort = $request->get('sort', 'newest');
        $q = $request->get('q', '');
        $hideSold = $request->boolean('hide_sold');

        $query = Product::where('lot_no', $lotNo)->where('status', '!=', 'hidden');
        if ($q !== '') {
            $query->where('code', 'like', '%'.$q.'%');
        }
        if ($hideSold) {
            $query->where('status', 'available');
        }
        match ($sort) {
            'code' => $query->orderBy('code'),
            'available' => $query->orderByRaw("CASE WHEN status='available' THEN 0 ELSE 1 END")->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };
        $products = $query->paginate(48)->withQueryString();
        $this->attachReservationStatus($request, $products);

        return view('shop.lot', compact('lot', 'category', 'products', 'sort', 'q', 'hideSold'));
    }

    /**
     * Attach each product's live reservation state (reserved by me / by
     * another shopper / free) so the card shows it on first paint — the
     * JS poll then keeps it fresh every 10 seconds.
     */
    protected function attachReservationStatus(Request $request, $products): void
    {
        $ids = $products->pluck('id')->all();
        if ($ids === []) {
            return;
        }
        $status = app(ReservationService::class)
            ->statusFor($ids, (string) $request->session()->get('lcm_cart_token', ''));
        foreach ($products as $p) {
            $p->setAttribute('reservation_status', $status[$p->id] ?? null);
        }
    }

    public function product(Request $request, $id)
    {
        $product = Product::with('category')->findOrFail($id);
        abort_if($product->status === 'hidden', 404);
        $related = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('status', 'available')
            ->orderByDesc('id')->limit(8)->get();

        $status = app(ReservationService::class)->statusFor(
            $related->pluck('id')->push($product->id)->all(),
            (string) $request->session()->get('lcm_cart_token', '')
        );
        $product->setAttribute('reservation_status', $status[$product->id] ?? null);
        foreach ($related as $p) {
            $p->setAttribute('reservation_status', $status[$p->id] ?? null);
        }

        return view('shop.product', compact('product', 'related'));
    }

    /** Reservation status for the current session token (polling). */
    public function reservationStatus(Request $request, ReservationService $reservations)
    {
        $ids = $request->input('ids', []);
        $token = $request->session()->get('lcm_cart_token', '');
        return response()->json($reservations->statusFor((array) $ids, (string) $token));
    }

    /** Staff code lookup (staff-assisted mode only). */
    public function staffLookup(Request $request)
    {
        if ($request->cookie('lcm_staff_order_mode') !== '1' || !auth()->check()) {
            return response()->json(['error' => 'Permission denied'], 403);
        }
        $term = trim((string) $request->get('code', ''));
        if ($term === '' || strlen($term) > 60) {
            return response()->json(['error' => 'Enter a valid saree code'], 400);
        }
        $rows = Product::where('code', 'like', '%'.$term.'%')->orderByRaw('CASE WHEN code = ? THEN 0 ELSE 1 END', [$term])->limit(25)->get();
        return response()->json($rows->map(fn ($p) => [
            'id' => $p->id, 'code' => $p->code, 'price' => (float) $p->price,
            'status' => $p->status, 'sold_out' => $p->status !== 'available' || $p->stock_quantity < 1,
            'image' => $p->image_path ? asset('storage/'.$p->image_path) : '',
            'url' => url('/c/'.$p->category_id),
        ]));
    }
}
