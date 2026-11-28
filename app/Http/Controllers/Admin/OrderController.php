<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use GuardsTables;

    public function index(Request $request)
    {
        $notice = $this->missingTablesNotice(['orders', 'order_items']);
        $status = $request->input('status');
        $date = $request->input('date');
        $search = trim((string) $request->input('search', ''));

        $orders = collect();
        if ($this->tableExists('orders')) {
            $q = DB::table('orders')->orderByDesc('created_at');
            if ($status) {
                $q->where('status', $status);
            }
            if ($date) {
                $q->whereDate('created_at', $date);
            }
            if ($search !== '') {
                $q->where(function ($query) use ($search) {
                    $query->where('phone', 'like', '%'.$search.'%')
                        ->orWhere('customer_name', 'like', '%'.$search.'%')
                        ->orWhere('order_key', 'like', '%'.$search.'%')
                        ->orWhere('id', $search);
                    if ($this->tableExists('order_items')) {
                        $query->orWhereExists(function ($sub) use ($search) {
                            $sub->select(DB::raw(1))->from('order_items')
                                ->whereColumn('order_items.order_id', 'orders.id')
                                ->where('order_items.snapshot_code', 'like', '%'.$search.'%');
                        });
                    }
                });
            }
            $orders = $q->paginate(30)->withQueryString();
        }

        return view('admin.orders.index', compact('orders', 'notice', 'status', 'date', 'search'));
    }

    public function show(int $id)
    {
        $order = $this->tableExists('orders') ? DB::table('orders')->where('id', $id)->first() : null;
        abort_if(! $order, 404);

        $items = $this->tableExists('order_items')
            ? DB::table('order_items')->where('order_id', $id)->get()
            : collect();
        $activities = $this->tableExists('order_activities')
            ? DB::table('order_activities')->where('order_id', $id)->orderByDesc('created_at')->get()
            : collect();
        $targets = $this->tableExists('orders')
            ? DB::table('orders')->where('id', '!=', $id)->where('status', '!=', 'merged')
                ->where('phone', $order->phone)->orderByDesc('created_at')->limit(20)->get()
            : collect();

        return view('admin.orders.show', compact('order', 'items', 'activities', 'targets'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,cancelled,archived'],
        ]);
        $order = DB::table('orders')->where('id', $id)->first();
        abort_if(! $order, 404);

        $update = ['status' => $data['status'], 'updated_at' => now()];
        if ($data['status'] === 'confirmed') {
            $update['confirmed_at'] = now();
        }
        DB::table('orders')->where('id', $id)->update($update);
        $this->logActivity($id, 'status_change', 'স্ট্যাটাস পরিবর্তন: '.$order->status.' → '.$data['status']);

        return back()->with('status', 'অর্ডারের স্ট্যাটাস আপডেট হয়েছে।');
    }

    public function addNote(Request $request, int $id)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $order = DB::table('orders')->where('id', $id)->first();
        abort_if(! $order, 404);

        DB::table('orders')->where('id', $id)->update([
            'note' => trim(($order->note ? $order->note."\n" : '').$data['note']),
            'updated_at' => now(),
        ]);
        $this->logActivity($id, 'note', $data['note']);

        return back()->with('status', 'নোট যোগ হয়েছে।');
    }

    public function adjust(Request $request, int $id)
    {
        $data = $request->validate([
            'manual_adjustment' => ['required', 'numeric'],
            'adjustment_note' => ['nullable', 'string', 'max:255'],
        ]);
        $order = DB::table('orders')->where('id', $id)->first();
        abort_if(! $order, 404);

        $total = (float) $order->subtotal + (float) $order->delivery_charge + (float) $data['manual_adjustment'];
        DB::table('orders')->where('id', $id)->update([
            'manual_adjustment' => $data['manual_adjustment'],
            'adjustment_note' => $data['adjustment_note'],
            'total' => $total,
            'updated_at' => now(),
        ]);
        $this->logActivity($id, 'adjustment', 'ম্যানুয়াল অ্যাডজাস্টমেন্ট: ৳'.number_format((float) $data['manual_adjustment'], 2).' ('.($data['adjustment_note'] ?? '').')');

        return back()->with('status', 'অ্যাডজাস্টমেন্ট সংরক্ষিত হয়েছে। মোট: ৳'.number_format($total, 2));
    }

    /** Merge source order ($id) into target order: items move, source becomes merged. */
    public function merge(Request $request, int $id)
    {
        $data = $request->validate(['target_order_id' => ['required', 'integer', 'different:id']]);
        $source = DB::table('orders')->where('id', $id)->first();
        $target = DB::table('orders')->where('id', $data['target_order_id'])->first();
        abort_if(! $source || ! $target, 404);
        abort_if($source->status === 'merged', 400, 'এই অর্ডারটি আগেই মার্জ করা হয়েছে।');

        DB::transaction(function () use ($source, $target) {
            if ($this->tableExists('order_items')) {
                DB::table('order_items')->where('order_id', $source->id)->update(['order_id' => $target->id]);
            }
            $newSubtotal = (float) $target->subtotal + (float) $source->subtotal;
            $newTotal = $newSubtotal + (float) $target->delivery_charge + (float) $target->manual_adjustment;
            DB::table('orders')->where('id', $target->id)->update([
                'subtotal' => $newSubtotal, 'total' => $newTotal, 'updated_at' => now(),
            ]);
            DB::table('orders')->where('id', $source->id)->update([
                'status' => 'merged', 'merged_into_id' => $target->id, 'updated_at' => now(),
            ]);
        });

        $this->logActivity($source->id, 'merge', 'অর্ডার #'.$target->id.' ('.$target->order_key.') এর সাথে মার্জ করা হয়েছে।');
        $this->logActivity($target->id, 'merge', 'অর্ডার #'.$source->id.' ('.$source->order_key.') থেকে আইটেম মার্জ করা হয়েছে।');

        return redirect()->route('admin.orders.show', $target->id)->with('status', 'অর্ডার মার্জ হয়েছে।');
    }

    public function bookSteadfast(Request $request, int $id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        abort_if(! $order, 404);

        // SteadfastService is Agent B's; it needs the Eloquent Order model too.
        if (class_exists(\App\Services\SteadfastService::class) && class_exists(\App\Models\Order::class)) {
            $account = null;
            if ($request->filled('courier_account_id') && $this->tableExists('courier_accounts')) {
                $acc = DB::table('courier_accounts')->where('id', $request->input('courier_account_id'))->first();
                if ($acc && class_exists(\App\Models\CourierAccount::class)) {
                    $account = \App\Models\CourierAccount::find($acc->id);
                }
            }
            $service = app(\App\Services\SteadfastService::class);
            $result = $service->createOrder(\App\Models\Order::findOrFail($id), $account);
            if (! empty($result['ok'])) {
                $this->logActivity($id, 'steadfast_booked', 'Steadfast বুকিং হয়েছে। Consignment: '.($result['consignment_id'] ?? $result['tracking_code'] ?? ''));
                $msg = ! empty($result['sandbox']) ? 'Steadfast বুকিং হয়েছে (স্যান্ডবক্স/টেস্ট মোড — আসল বুকিং নয়)।' : 'Steadfast বুকিং হয়েছে।';
                return back()->with('status', $msg);
            }
            DB::table('orders')->where('id', $id)->update([
                'steadfast_last_error' => $result['error'] ?? 'অজানা ত্রুটি', 'updated_at' => now(),
            ]);
            $this->logActivity($id, 'steadfast_failed', 'Steadfast বুকিং ব্যর্থ: '.($result['error'] ?? 'অজানা ত্রুটি'));
            return back()->with('error', 'Steadfast বুকিং ব্যর্থ: '.($result['error'] ?? 'অজানা ত্রুটি'));
        }

        // Service not ready yet: do not crash — record a note and tell the admin.
        $this->logActivity($id, 'steadfast_pending', 'Steadfast service এখনো তৈরি হয়নি — বুকিং করা যায়নি।');
        DB::table('orders')->where('id', $id)->update([
            'steadfast_last_error' => 'Steadfast service not ready yet', 'updated_at' => now(),
        ]);

        return back()->with('error', 'Steadfast service এখনো তৈরি হয়নি (Agent B) — বুকিং করা যায়নি, নোট সংরক্ষণ করা হয়েছে।');
    }

    public function markSundarbanBooked(int $id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        abort_if(! $order, 404);

        DB::table('orders')->where('id', $id)->update([
            'courier_type' => 'sundarban',
            'courier_status' => 'booked',
            'courier_booked_at' => now(),
            'updated_at' => now(),
        ]);
        $this->logActivity($id, 'courier_booked', 'সুন্দরবন কুরিয়ার বুকড হিসেবে চিহ্নিত করা হয়েছে।');

        return back()->with('status', 'সুন্দরবন কুরিয়ার বুকড হিসেবে চিহ্নিত হয়েছে।');
    }

    public function invoice(int $id)
    {
        $order = $this->tableExists('orders') ? DB::table('orders')->where('id', $id)->first() : null;
        abort_if(! $order, 404);
        $items = $this->tableExists('order_items')
            ? DB::table('order_items')->where('order_id', $id)->get()
            : collect();

        return view('admin.orders.invoice', compact('order', 'items'));
    }

    public function export(Request $request)
    {
        $status = $request->input('status');
        $date = $request->input('date');
        $rows = collect();
        if ($this->tableExists('orders')) {
            $q = DB::table('orders')->orderByDesc('created_at');
            if ($status) {
                $q->where('status', $status);
            }
            if ($date) {
                $q->whereDate('created_at', $date);
            }
            $rows = $q->get();
        }

        $filename = 'orders-'.now()->format('Y-m-d-His').'.csv';
        $headers = ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$filename}\""];

        return response()->stream(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel shows Bangla correctly
            fputcsv($out, ['ID', 'Order Key', 'Customer', 'Phone', 'Status', 'Subtotal', 'Delivery', 'Adjustment', 'Total', 'Courier', 'Created']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->id, $r->order_key, $r->customer_name, $r->phone, $r->status, $r->subtotal, $r->delivery_charge, $r->manual_adjustment, $r->total, $r->courier_type ?: ($r->steadfast_consignment_id ? 'steadfast' : ''), $r->created_at]);
            }
            fclose($out);
        }, 200, $headers);
    }
}
