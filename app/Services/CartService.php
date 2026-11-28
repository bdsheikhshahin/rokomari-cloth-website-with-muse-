<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * CartService — session-token cart backed by the `carts` / `cart_items`
 * tables in BUILD_SPEC.md. Every add / qty change goes through
 * ReservationService so a live single-piece item can never be sold twice.
 *
 * Session token key: `lcm_cart_token`.
 * Live single-piece qty is forced to 1; shop / multi-stock allows qty up
 * to the available quantity.
 */
class CartService
{
    public const SESSION_TOKEN_KEY = 'lcm_cart_token';

    protected ReservationService $reservations;

    /** Session token for the current cart (set by currentCart()). */
    protected ?string $token = null;

    public function __construct(?ReservationService $reservations = null)
    {
        $this->reservations = $reservations ?? new ReservationService;
    }

    /**
     * Get (or create) the cart for the current session.
     * Returns the carts table row as an object, or null if no session is available.
     */
    public function currentCart($request = null)
    {
        $token = $this->resolveToken($request);
        if ($token === null) {
            return null;
        }
        $this->token = $token;

        $cart = DB::table('carts')->where('session_token', $token)->first();
        if (! $cart) {
            $now = now();
            $id = DB::table('carts')->insertGetId([
                'session_token' => $token,
                'phone' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $cart = DB::table('carts')->where('id', $id)->first();
        }

        return $cart;
    }

    public function token(): ?string
    {
        return $this->token ?? $this->resolveToken();
    }

    /**
     * Add a product to the cart. Merges qty for shop / multi-stock products;
     * qty is forced to 1 for live single-piece products.
     *
     * @return array{ok: bool, message: string, quantity?: int}
     */
    public function add(int $productId, int $qty = 1, $request = null): array
    {
        $cart = $this->currentCart($request);
        if (! $cart) {
            return ['ok' => false, 'message' => 'Cart is not available (no session).'];
        }

        $product = DB::table('products')->where('id', $productId)->first();
        if (! $product) {
            return ['ok' => false, 'message' => 'Product not found.'];
        }
        if (($product->status ?? 'available') !== 'available') {
            return ['ok' => false, 'message' => 'Product is not available.'];
        }

        $isMulti = (int) ($product->is_multi_stock ?? 0) === 1;
        $existing = DB::table('cart_items')
            ->where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->first();
        $existingQty = $existing ? (int) $existing->quantity : 0;

        $newQty = $isMulti ? max(1, $existingQty + max(1, $qty)) : 1;

        $reserved = $this->reservations->reserve($productId, $cart->session_token, $newQty);
        if (! $reserved['ok']) {
            return ['ok' => false, 'message' => $reserved['message'] ?? 'Product is no longer available.'];
        }

        $now = now();
        DB::table('cart_items')->updateOrInsert(
            ['cart_id' => $cart->id, 'product_id' => $productId],
            [
                'quantity' => $newQty,
                'reservation_id' => $this->reservationId($productId, $cart->session_token),
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
        DB::table('carts')->where('id', $cart->id)->update(['updated_at' => $now]);

        return ['ok' => true, 'message' => 'Added to cart.', 'quantity' => $newQty];
    }

    /**
     * Set the quantity of a cart item (0 removes it).
     *
     * @return array{ok: bool, message: string, quantity?: int}
     */
    public function updateQty(int $productId, int $qty, $request = null): array
    {
        $cart = $this->currentCart($request);
        if (! $cart) {
            return ['ok' => false, 'message' => 'Cart is not available (no session).'];
        }

        if ($qty <= 0) {
            return $this->remove($productId, $request);
        }

        $product = DB::table('products')->where('id', $productId)->first();
        if (! $product) {
            return ['ok' => false, 'message' => 'Product not found.'];
        }

        $isMulti = (int) ($product->is_multi_stock ?? 0) === 1;
        $newQty = $isMulti ? max(1, $qty) : 1;

        $reserved = $this->reservations->reserve($productId, $cart->session_token, $newQty);
        if (! $reserved['ok']) {
            return ['ok' => false, 'message' => $reserved['message'] ?? 'Requested quantity is not available.'];
        }

        DB::table('cart_items')
            ->where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->update([
                'quantity' => $newQty,
                'reservation_id' => $this->reservationId($productId, $cart->session_token),
                'updated_at' => now(),
            ]);

        return ['ok' => true, 'message' => 'Quantity updated.', 'quantity' => $newQty];
    }

    /** Remove one item from the cart and release its reservation. */
    public function remove(int $productId, $request = null): array
    {
        $cart = $this->currentCart($request);
        if (! $cart) {
            return ['ok' => false, 'message' => 'Cart is not available (no session).'];
        }

        DB::table('cart_items')
            ->where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->delete();
        $this->reservations->release($productId, $cart->session_token);

        return ['ok' => true, 'message' => 'Removed from cart.'];
    }

    /** Empty the cart and release all of its reservations. */
    public function clear($request = null): array
    {
        $cart = $this->currentCart($request);
        if (! $cart) {
            return ['ok' => true, 'message' => 'Cart already empty.'];
        }

        $productIds = DB::table('cart_items')
            ->where('cart_id', $cart->id)
            ->pluck('product_id')->all();

        DB::table('cart_items')->where('cart_id', $cart->id)->delete();
        $this->reservations->releaseForOrder($productIds, $cart->session_token);

        return ['ok' => true, 'message' => 'Cart cleared.'];
    }

    /**
     * Cart items with their product row attached.
     * Each item has: id, cart_id, product_id, quantity, reservation_id,
     * plus product_* fields (code, price, stock_quantity, is_multi_stock,
     * status, image_path, category_id, lot_no).
     */
    public function items($request = null)
    {
        $cart = $this->currentCart($request);
        if (! $cart) {
            return collect();
        }

        return DB::table('cart_items')
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->where('cart_items.cart_id', $cart->id)
            ->orderBy('cart_items.id')
            ->select([
                'cart_items.id as id',
                'cart_items.cart_id as cart_id',
                'cart_items.product_id as product_id',
                'cart_items.quantity as quantity',
                'cart_items.reservation_id as reservation_id',
                'products.code as product_code',
                'products.price as product_price',
                'products.stock_quantity as product_stock_quantity',
                'products.is_multi_stock as product_is_multi_stock',
                'products.status as product_status',
                'products.image_path as product_image_path',
                'products.category_id as product_category_id',
                'products.lot_no as product_lot_no',
            ])
            ->get();
    }

    /**
     * Money totals. Delivery charge comes from settings
     * (`delivery_inside_dhaka` 80 / `delivery_outside_dhaka` 150 — same as
     * the running site); an empty cart charges no delivery. More than
     * `delivery_extra_after` (default 6) sarees add `delivery_extra_per_item`
     * (default 10) per extra saree.
     *
     * @param  string|null  $deliveryArea  'inside_dhaka' | 'outside_dhaka' (anything containing "outside" counts as outside)
     * @return array{subtotal: float, delivery_charge: float, total: float, items_count: int}
     */
    public function totals($deliveryArea = null, $request = null): array
    {
        $items = $this->items($request);
        $subtotal = 0.0;
        $count = 0;
        foreach ($items as $item) {
            $subtotal += (float) $item->product_price * (int) $item->quantity;
            $count += (int) $item->quantity;
        }

        $deliveryCharge = 0.0;
        if ($subtotal > 0) {
            $area = $deliveryArea ?? $this->sessionValue('delivery_area', 'inside_dhaka');
            $isOutside = str_contains(strtolower((string) $area), 'outside')
                || str_contains(strtolower((string) $area), 'out_dhaka');
            $deliveryCharge = (float) $this->setting(
                $isOutside ? 'delivery_outside_dhaka' : 'delivery_inside_dhaka',
                $isOutside ? 150 : 80
            );
            $extraAfter = (int) $this->setting('delivery_extra_after', 6);
            $extraPer = (float) $this->setting('delivery_extra_per_item', 10);
            if ($count > $extraAfter) {
                $deliveryCharge += ($count - $extraAfter) * $extraPer;
            }
        }

        return [
            'subtotal' => round($subtotal, 2),
            'delivery_charge' => round($deliveryCharge, 2),
            'total' => round($subtotal + $deliveryCharge, 2),
            'items_count' => $count,
        ];
    }

    /**
     * Re-check everything right before checkout: cart not empty, every
     * product still available / not sold or hidden, reservations still hold.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function validateForCheckout($request = null): array
    {
        $cart = $this->currentCart($request);
        $errors = [];
        if (! $cart) {
            return ['ok' => false, 'errors' => ['Cart is not available.']];
        }

        $items = $this->items($request);
        if ($items->isEmpty()) {
            return ['ok' => false, 'errors' => ['Your cart is empty.']];
        }

        $productIds = $items->pluck('product_id')->all();
        $quantities = [];
        foreach ($items as $item) {
            $quantities[(int) $item->product_id] = (int) $item->quantity;
            if (($item->product_status ?? 'available') !== 'available') {
                $errors[] = "Product {$item->product_code} is no longer available.";
            }
        }

        foreach ($this->reservations->conflicts($productIds, $cart->session_token, $quantities) as $conflict) {
            $errors[] = $conflict['message'];
        }

        return ['ok' => $errors === [], 'errors' => $errors];
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    protected function reservationId(int $productId, string $token): ?int
    {
        $row = DB::table('reservations')
            ->where('product_id', $productId)
            ->where('session_token', $token)
            ->first();

        return $row ? (int) $row->id : null;
    }

    /** Resolve the session token, creating one if needed. Returns null only when no session exists at all. */
    protected function resolveToken($request = null): ?string
    {
        try {
            $session = null;
            if ($request instanceof Request && $request->hasSession()) {
                $session = $request->session();
            } elseif (function_exists('session') && session()->isStarted()) {
                $session = session();
            }

            if ($session === null) {
                // No HTTP session (e.g. console / tests): fall back to the
                // token already held on this instance, if any.
                return $this->token;
            }

            $token = $session->get(self::SESSION_TOKEN_KEY);
            if (! is_string($token) || $token === '') {
                $token = Str::random(40);
                $session->put(self::SESSION_TOKEN_KEY, $token);
            }
            $this->token = $token;

            return $token;
        } catch (\Throwable) {
            return $this->token;
        }
    }

    protected function sessionValue(string $key, $default = null)
    {
        try {
            return session($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    protected function setting(string $key, $default = null)
    {
        try {
            if (class_exists(\App\Models\Setting::class) && method_exists(\App\Models\Setting::class, 'get')) {
                return \App\Models\Setting::get($key, $default);
            }
            $value = DB::table('settings')->where('key', $key)->value('value');

            return $value === null ? $default : $value;
        } catch (\Throwable) {
            return $default;
        }
    }
}
