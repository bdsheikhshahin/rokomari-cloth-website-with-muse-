<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ReservationService — single-piece (stock 1, not multi-stock) products must
 * never be double-reserved across different session tokens.
 *
 * Stock check = stock_quantity
 *   minus active reservations held by OTHER session tokens
 *   minus pending-order holds (order_items on orders with status
 *   pending|confirmed — cancelled / archived / merged orders do not hold).
 *
 * Written against the exact table/column names in BUILD_SPEC.md
 * (reservations, products, orders, order_items). Uses the DB facade so it
 * works whether or not the Eloquent models exist yet.
 */
class ReservationService
{
    /**
     * Reservation window in minutes, from the `reservation_minutes` setting
     * (default 10), clamped to 5..1440.
     */
    public function minutes(): int
    {
        $raw = $this->setting('reservation_minutes', 10);

        return max(5, min(1440, (int) $raw));
    }

    /**
     * Reserve $qty of a product for a session token.
     *
     * @return array{ok: bool, message: string, expires_at?: string|null, quantity?: int, available?: int}
     */
    public function reserve(int $productId, string $token, int $qty = 1): array
    {
        $token = trim($token);
        if ($token === '') {
            return ['ok' => false, 'message' => 'Missing session token.'];
        }

        $product = DB::table('products')->where('id', $productId)->first();
        if (! $product) {
            return ['ok' => false, 'message' => 'Product not found.'];
        }
        if (($product->status ?? 'available') !== 'available') {
            return ['ok' => false, 'message' => 'Product is not available.'];
        }

        // Single-piece (not multi-stock): qty is always forced to 1.
        $qty = $this->isMultiStock($product) ? max(1, $qty) : 1;

        $expiresAt = Carbon::now()->addMinutes($this->minutes());

        try {
            return DB::transaction(function () use ($productId, $token, $qty, $product, $expiresAt) {
                // Re-check inside the transaction so two concurrent requests
                // cannot both pass the stock check for a single-piece item.
                $available = $this->availableQtyForToken($product, $token);

                if ($available < $qty) {
                    return [
                        'ok' => false,
                        'message' => 'Product is no longer available in the requested quantity.',
                        'available' => $available,
                    ];
                }

                $now = Carbon::now();
                DB::table('reservations')->updateOrInsert(
                    ['product_id' => $productId, 'session_token' => $token],
                    [
                        'quantity' => $qty,
                        'expires_at' => $expiresAt,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );

                return [
                    'ok' => true,
                    'message' => 'Reserved.',
                    'expires_at' => $expiresAt->toDateTimeString(),
                    'quantity' => $qty,
                    'available' => $available - $qty,
                ];
            });
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'message' => 'Could not reserve the product. Please try again.'];
        }
    }

    /** Release one product's reservation for a session token. Returns rows deleted. */
    public function release(int $productId, string $token): int
    {
        return (int) DB::table('reservations')
            ->where('product_id', $productId)
            ->where('session_token', $token)
            ->delete();
    }

    /** Delete all expired reservations. Returns rows deleted. */
    public function releaseExpired(): int
    {
        return (int) DB::table('reservations')
            ->where('expires_at', '<=', Carbon::now())
            ->delete();
    }

    /**
     * Availability snapshot for a list of product ids, from $token's point of view.
     *
     * @return array<int, array{product_id:int, available:int, reserved_by_me:int, reserved_by_others:int, expires_at:string|null, others_expires_at:string|null, is_reserved_by_me:bool}>
     */
    public function statusFor(array $productIds, string $token): array
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        $result = [];

        if ($productIds === []) {
            return $result;
        }

        $products = DB::table('products')->whereIn('id', $productIds)->get()->keyBy('id');
        $now = Carbon::now();

        $mine = DB::table('reservations')
            ->whereIn('product_id', $productIds)
            ->where('session_token', $token)
            ->where('expires_at', '>', $now)
            ->get()->keyBy('product_id');

        $others = DB::table('reservations')
            ->selectRaw('product_id, COALESCE(SUM(quantity), 0) as total, MIN(expires_at) as earliest')
            ->whereIn('product_id', $productIds)
            ->where('session_token', '<>', $token)
            ->where('expires_at', '>', $now)
            ->groupBy('product_id')
            ->get()->keyBy('product_id');

        foreach ($productIds as $id) {
            $product = $products->get($id);
            if (! $product) {
                $result[$id] = [
                    'product_id' => $id, 'available' => 0, 'reserved_by_me' => 0,
                    'reserved_by_others' => 0, 'expires_at' => null, 'others_expires_at' => null, 'is_reserved_by_me' => false,
                ];
                continue;
            }

            $myQty = isset($mine[$id]) ? (int) $mine[$id]->quantity : 0;
            $otherRow = $others->get($id);
            $otherQty = $otherRow ? (int) $otherRow->total : 0;
            $holds = $this->pendingOrderHolds($id);
            // Available to THIS token: my own reservation counts as mine.
            $available = max(0, (int) $product->stock_quantity - $otherQty - $holds);

            $result[$id] = [
                'product_id' => $id,
                'available' => $available,
                'reserved_by_me' => $myQty,
                'reserved_by_others' => $otherQty,
                'expires_at' => isset($mine[$id]) ? (string) $mine[$id]->expires_at : null,
                // Earliest expiry among OTHER shoppers' holds — drives the
                // "someone else selected it" countdown on the product card.
                'others_expires_at' => $otherRow ? (string) $otherRow->earliest : null,
                'is_reserved_by_me' => $myQty > 0,
            ];
        }

        return $result;
    }

    /**
     * Quantity still free for sale, ignoring who holds it.
     * Accepts a product id, a DB row / Eloquent model, or an array.
     * Optional $excludeToken: reservations of that token are not subtracted
     * (used when re-checking a token's own reservation).
     */
    public function availableQty($product, ?string $excludeToken = null): int
    {
        $row = $this->normalizeProduct($product);
        if (! $row) {
            return 0;
        }

        return $this->availableQtyForToken($row, $excludeToken);
    }

    /**
     * Products whose requested quantity cannot be satisfied for $token.
     *
     * @param  array<int>  $productIds
     * @param  array<int,int>  $quantities  [product_id => requested qty]
     * @return array<int, array{product_id:int, requested:int, available:int, message:string}>
     */
    public function conflicts(array $productIds, string $token, array $quantities = []): array
    {
        $conflicts = [];
        $status = $this->statusFor($productIds, $token);

        foreach ($productIds as $id) {
            $id = (int) $id;
            $requested = (int) ($quantities[$id] ?? 1);
            $available = (int) ($status[$id]['available'] ?? 0);

            if ($requested < 1) {
                $requested = 1;
            }
            if ($requested > $available) {
                $conflicts[$id] = [
                    'product_id' => $id,
                    'requested' => $requested,
                    'available' => $available,
                    'message' => $available <= 0
                        ? 'This product has just been reserved / sold by someone else.'
                        : "Only {$available} left of this product.",
                ];
            }
        }

        return $conflicts;
    }

    /** Release all reservations for $token on the given product ids. Returns rows deleted. */
    public function releaseForOrder(array $productIds, string $token): int
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if ($productIds === [] || trim($token) === '') {
            return 0;
        }

        return (int) DB::table('reservations')
            ->whereIn('product_id', $productIds)
            ->where('session_token', $token)
            ->delete();
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /** Available qty for one token: stock - other tokens' reservations - pending-order holds. */
    protected function availableQtyForToken($product, ?string $excludeToken = null): int
    {
        $id = (int) ($product->id ?? $product['id'] ?? 0);
        $stock = (int) ($product->stock_quantity ?? 0);
        if ($id <= 0 || $stock <= 0) {
            return 0;
        }

        $query = DB::table('reservations')
            ->where('product_id', $id)
            ->where('expires_at', '>', Carbon::now());
        if ($excludeToken !== null && $excludeToken !== '') {
            $query->where('session_token', '<>', $excludeToken);
        }
        $reserved = (int) $query->sum('quantity');

        return max(0, $stock - $reserved - $this->pendingOrderHolds($id));
    }

    /** Units of a product held by orders that are still pending/confirmed. */
    protected function pendingOrderHolds(int $productId): int
    {
        try {
            return (int) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('order_items.product_id', $productId)
                ->whereIn('orders.status', ['pending', 'confirmed'])
                ->sum('order_items.quantity');
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function isMultiStock($product): bool
    {
        return (int) ($product->is_multi_stock ?? 0) === 1;
    }

    protected function normalizeProduct($product)
    {
        if (is_int($product) || (is_string($product) && is_numeric($product))) {
            return DB::table('products')->where('id', (int) $product)->first();
        }
        if (is_array($product)) {
            return (object) $product;
        }

        return $product; // Eloquent model / stdClass row
    }

    /** Read a setting, preferring the Setting model when it exists, else the settings table. */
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
