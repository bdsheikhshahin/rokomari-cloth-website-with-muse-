<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use GuardsTables;

    public function dashboard(Request $request)
    {
        $from = $request->input('from', today()->toDateString());
        $to = $request->input('to', today()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $rangeStart = $from.' 00:00:00';
        $rangeEnd = $to.' 23:59:59';

        $notice = $this->missingTablesNotice(['orders', 'order_items', 'products', 'lots', 'categories', 'reservations', 'settings']);

        // ---- Orders & Sales (date range) ----
        $ordersInRange = $this->tableExists('orders')
            ? DB::table('orders')->whereBetween('created_at', [$rangeStart, $rangeEnd])
            : null;

        $sales = [
            'total_orders' => $ordersInRange ? (clone $ordersInRange)->count() : 0,
            'pending' => $ordersInRange ? (clone $ordersInRange)->where('status', 'pending')->count() : 0,
            'confirmed' => $ordersInRange ? (clone $ordersInRange)->where('status', 'confirmed')->count() : 0,
            'cancelled' => $ordersInRange ? (clone $ordersInRange)->where('status', 'cancelled')->count() : 0,
            'merged' => $ordersInRange ? (clone $ordersInRange)->where('status', 'merged')->count() : 0,
            'confirmed_amount' => $ordersInRange ? (float) (clone $ordersInRange)->where('status', 'confirmed')->sum('total') : 0,
            'pieces' => 0,
        ];

        if ($this->tableExists('orders') && $this->tableExists('order_items')) {
            $sales['pieces'] = (int) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereBetween('orders.created_at', [$rangeStart, $rangeEnd])
                ->where('orders.status', '!=', 'merged')
                ->sum('order_items.quantity');
        }

        // Parcel missing: confirmed but no courier booking at all.
        $parcelMissingCount = 0;
        $parcelMissing = collect();
        if ($this->tableExists('orders')) {
            $missing = DB::table('orders')
                ->where('status', 'confirmed')
                ->whereNull('steadfast_consignment_id')
                ->where(function ($q) {
                    $q->whereNull('courier_type')->orWhere('courier_type', '');
                });
            $parcelMissingCount = (clone $missing)->count();
            $parcelMissing = (clone $missing)->orderByDesc('created_at')->limit(10)->get();
        }
        $sales['parcel_missing'] = $parcelMissingCount;

        // ---- Shift / Batch counter ----
        $batchStartedAt = $this->setting('sales_batch_started_at');
        $shiftStart = $batchStartedAt ?: today()->toDateString().' 00:00:00';
        $shift = ['orders' => 0, 'pieces' => 0, 'amount' => 0, 'confirmed' => 0, 'pending' => 0, 'cancelled' => 0];
        if ($this->tableExists('orders')) {
            $shiftQ = DB::table('orders')->where('created_at', '>=', $shiftStart)->where('status', '!=', 'merged');
            $shift = [
                'orders' => (clone $shiftQ)->count(),
                'pieces' => 0,
                'amount' => (float) (clone $shiftQ)->where('status', 'confirmed')->sum('total'),
                'confirmed' => (clone $shiftQ)->where('status', 'confirmed')->count(),
                'pending' => (clone $shiftQ)->where('status', 'pending')->count(),
                'cancelled' => (clone $shiftQ)->where('status', 'cancelled')->count(),
            ];
            if ($this->tableExists('order_items')) {
                $shift['pieces'] = (int) DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.created_at', '>=', $shiftStart)
                    ->where('orders.status', '!=', 'merged')
                    ->sum('order_items.quantity');
            }
        }

        // ---- Category sales: date range AND shift (delivery charge excluded — items only; merged items counted once on the destination order) ----
        $categorySalesDate = $this->categorySales($rangeStart, $rangeEnd);
        $categorySalesShift = $this->categorySales($shiftStart, null);

        // ---- Shift History: past batches + custom datetime range (last 500 confirmed orders) ----
        $history = json_decode((string) $this->setting('sales_batch_history', '[]'), true) ?: [];
        $history = array_reverse(is_array($history) ? $history : []);
        $histFrom = $request->input('hist_from');
        $histTo = $request->input('hist_to');
        $histReport = null;
        if ($histFrom && $histTo && $this->tableExists('orders')) {
            $confirmed = DB::table('orders')
                ->where('status', 'confirmed')
                ->whereBetween('created_at', [$histFrom, $histTo])
                ->orderByDesc('created_at')
                ->limit(500)
                ->get();
            $ids = $confirmed->pluck('id')->all();
            $pieces = $ids && $this->tableExists('order_items')
                ? (int) DB::table('order_items')->whereIn('order_id', $ids)->sum('quantity')
                : 0;
            $histReport = [
                'from' => $histFrom, 'to' => $histTo,
                'orders' => $confirmed->count(),
                'pieces' => $pieces,
                'amount' => (float) $confirmed->sum('total'),
            ];
        }

        // ---- Courier Status (date range) ----
        $courier = ['steadfast_booked' => 0, 'sundarban_booked' => 0, 'sf_delivered' => 0, 'sf_pending' => 0, 'sf_cancelled' => 0, 'sf_partial' => 0];
        if ($this->tableExists('orders')) {
            $cq = DB::table('orders')->whereBetween('created_at', [$rangeStart, $rangeEnd]);
            $courier = [
                'steadfast_booked' => (clone $cq)->whereNotNull('steadfast_consignment_id')->count(),
                'sundarban_booked' => (clone $cq)->where('courier_type', 'sundarban')->where('courier_status', 'booked')->count(),
                'sf_delivered' => (clone $cq)->where('steadfast_status', 'delivered')->count(),
                'sf_pending' => (clone $cq)->whereNotNull('steadfast_consignment_id')
                    ->where(function ($q) {
                        $q->whereNull('steadfast_status')
                            ->orWhereIn('steadfast_status', ['pending', 'booked', 'in_transit']);
                    })->count(),
                'sf_cancelled' => (clone $cq)->where('steadfast_status', 'cancelled')->count(),
                'sf_partial' => (clone $cq)->where('steadfast_status', 'partial_delivered')->count(),
            ];
        }

        // ---- Live Lots ----
        $lots = collect();
        if ($this->tableExists('lots')) {
            $lots = DB::table('lots')->orderBy('lot_no')->get();
            if ($this->tableExists('products')) {
                foreach ($lots as $lot) {
                    $lot->product_count = DB::table('products')->where('lot_id', $lot->id)->count();
                    $lot->sold_count = DB::table('products')->where('lot_id', $lot->id)->where('status', 'sold')->count();
                }
            } else {
                foreach ($lots as $lot) {
                    $lot->product_count = 0;
                    $lot->sold_count = 0;
                }
            }
        }

        // ---- Profit card: confirmed amount minus cost (only cost_price > 0) ----
        $profit = ['confirmed_amount' => $sales['confirmed_amount'], 'cost_total' => 0, 'profit' => $sales['confirmed_amount']];
        if ($this->tableExists('orders') && $this->tableExists('order_items') && $this->tableExists('products')) {
            $cost = (float) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->whereBetween('orders.created_at', [$rangeStart, $rangeEnd])
                ->where('orders.status', 'confirmed')
                ->where('products.cost_price', '>', 0)
                ->sum(DB::raw('products.cost_price * order_items.quantity'));
            $profit['cost_total'] = $cost;
            $profit['profit'] = $sales['confirmed_amount'] - $cost;
        }

        // ---- Low-stock alerts: stock <= 2 and available ----
        $lowStock = collect();
        if ($this->tableExists('products')) {
            $lowStock = DB::table('products')
                ->where('status', 'available')
                ->where('stock_quantity', '<=', 2)
                ->orderBy('stock_quantity')
                ->limit(50)
                ->get();
        }

        $reservationMinutes = (int) ($this->setting('reservation_minutes', 10) ?? 10);
        $latestOrderId = $this->tableExists('orders') ? (int) (DB::table('orders')->max('id') ?? 0) : 0;

        return view('admin.dashboard', compact(
            'from', 'to', 'notice', 'sales', 'parcelMissing', 'parcelMissingCount',
            'batchStartedAt', 'shiftStart', 'shift',
            'categorySalesDate', 'categorySalesShift',
            'history', 'histFrom', 'histTo', 'histReport',
            'courier', 'lots', 'profit', 'lowStock',
            'reservationMinutes', 'latestOrderId'
        ));
    }

    /** Category sales for orders created in [$start, $end] (end null = open-ended). */
    protected function categorySales(string $start, ?string $end)
    {
        if (! $this->tableExists('orders') || ! $this->tableExists('order_items')) {
            return collect();
        }

        $q = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', $start)
            ->where('orders.status', '!=', 'merged')
            ->select('order_items.snapshot_category as category')
            ->selectRaw('SUM(order_items.quantity) as pieces')
            ->selectRaw('SUM(order_items.snapshot_price * order_items.quantity) as amount')
            ->groupBy('order_items.snapshot_category')
            ->orderByDesc('amount');

        if ($end !== null) {
            $q->where('orders.created_at', '<=', $end);
        }

        return $q->get();
    }

    /** Start a new sales batch: archive the current one into history, reset the start time. */
    public function startBatch(Request $request)
    {
        $batchStartedAt = $this->setting('sales_batch_started_at');
        $shiftStart = $batchStartedAt ?: today()->toDateString().' 00:00:00';

        if ($this->tableExists('orders')) {
            $q = DB::table('orders')->where('created_at', '>=', $shiftStart)->where('status', '!=', 'merged');
            $amount = (float) (clone $q)->where('status', 'confirmed')->sum('total');
            $pieces = 0;
            if ($this->tableExists('order_items')) {
                $pieces = (int) DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.created_at', '>=', $shiftStart)
                    ->where('orders.status', '!=', 'merged')
                    ->sum('order_items.quantity');
            }
            $history = json_decode((string) $this->setting('sales_batch_history', '[]'), true) ?: [];
            $history[] = [
                'started_at' => $shiftStart,
                'ended_at' => now()->toDateTimeString(),
                'orders' => (clone $q)->count(),
                'pieces' => $pieces,
                'amount' => $amount,
                'confirmed' => (clone $q)->where('status', 'confirmed')->count(),
                'pending' => (clone $q)->where('status', 'pending')->count(),
                'cancelled' => (clone $q)->where('status', 'cancelled')->count(),
            ];
            $this->saveSetting('sales_batch_history', json_encode($history));
        }

        $this->saveSetting('sales_batch_started_at', now()->toDateTimeString());

        return redirect()->route('admin.dashboard')->with('status', 'নতুন শিফট/ব্যাচ শুরু হয়েছে।');
    }

    public function updateReservationSettings(Request $request)
    {
        $data = $request->validate([
            'reservation_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ]);

        $ok = $this->saveSetting('reservation_minutes', $data['reservation_minutes']);

        return redirect()->route('admin.dashboard')->with(
            'status',
            $ok ? 'রিজার্ভেশন সময় আপডেট হয়েছে।' : 'সেটিংস টেবিল এখনো তৈরি হয়নি — সংরক্ষণ করা যায়নি।'
        );
    }

    /** Realtime polling: orders created after since_id. */
    public function newOrders(Request $request)
    {
        $sinceId = (int) $request->query('since_id', 0);

        if (! $this->tableExists('orders')) {
            return response()->json(['orders' => []]);
        }

        $orders = DB::table('orders')
            ->where('id', '>', $sinceId)
            ->orderBy('id')
            ->limit(50)
            ->get(['id', 'customer_name', 'total', 'status', 'created_at']);

        return response()->json(['orders' => $orders]);
    }
}
