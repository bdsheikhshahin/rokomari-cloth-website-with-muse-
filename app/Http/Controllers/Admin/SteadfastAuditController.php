<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class SteadfastAuditController extends Controller
{
    /** COD audit: what Steadfast should have collected vs order totals. */
    public function index(Request $request)
    {
        $from = $request->get('from', now()->format('Y-m-d'));
        $to = $request->get('to', now()->format('Y-m-d'));

        $orders = Order::whereNotNull('steadfast_consignment_id')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->orderByDesc('id')
            ->get();

        $rows = $orders->map(function (Order $o) {
            $isDelivered = in_array($o->steadfast_status, ['delivered', 'delivered_approval_pending', 'partial_delivered', 'partial_delivered_approval_pending'], true);
            $isCancelled = str_contains((string) $o->steadfast_status, 'cancel');
            // COD is collected only when delivered (and not cancelled/returned).
            $expectedCod = ($isDelivered && !$isCancelled) ? (float) $o->total : 0.0;
            return [
                'order' => $o,
                'expected_cod' => $expectedCod,
                'status_label' => $isCancelled ? 'বাতিল/ফেরত' : ($isDelivered ? 'ডেলিভারি হয়েছে' : 'পেন্ডিং'),
            ];
        });

        $summary = [
            'booked' => $rows->count(),
            'delivered' => $rows->where('status_label', 'ডেলিভারি হয়েছে')->count(),
            'expected_cod' => $rows->sum('expected_cod'),
            'orders_total' => $rows->sum(fn ($r) => (float) $r['order']->total),
        ];

        return view('admin.steadfast-audit', compact('rows', 'summary', 'from', 'to'));
    }
}
