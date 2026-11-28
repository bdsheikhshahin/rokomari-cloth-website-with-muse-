<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\BlockedPhone;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderActivity;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\DeliveryAreaDetector;
use App\Services\MetaCapiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show(Request $request, CartService $cart)
    {
        $items = $this->normalize($cart->items());
        if ($items->isEmpty()) {
            return redirect('/cart')->with('error', 'আপনার কার্ট খালি। প্রথমে শাড়ি পছন্দ করুন।');
        }
        $totals = $cart->totals();
        $staffMode = $request->cookie('lcm_staff_order_mode') === '1' && auth()->check();
        return view('shop.checkout', compact('items', 'totals', 'staffMode'));
    }

    protected function normalize($rows)
    {
        $ids = $rows->pluck('product_id')->all();
        $products = \App\Models\Product::with('category')->whereIn('id', $ids)->get()->keyBy('id');
        $resIds = $rows->pluck('reservation_id')->filter()->all();
        $reservations = \App\Models\Reservation::whereIn('id', $resIds)->get()->keyBy('id');
        return $rows->map(function ($row) use ($products, $reservations) {
            $row->product = $products->get($row->product_id);
            $row->reservation = $row->reservation_id ? $reservations->get($row->reservation_id) : null;
            return $row;
        });
    }

    public function lookupCustomer(Request $request)
    {
        $phone = $this->normalizePhone((string) $request->get('phone', ''));
        $customer = $phone ? Customer::where('phone', $phone)->first() : null;
        return response()->json($customer ? [
            'name' => $customer->name, 'address' => $customer->address,
            'delivery_area' => $customer->delivery_area, 'facebook' => $customer->facebook,
        ] : null);
    }

    public function store(Request $request, CartService $cart, MetaCapiService $capi)
    {
        $staffMode = $request->cookie('lcm_staff_order_mode') === '1' && auth()->check();

        $data = $request->validate([
            'customer_name' => 'required|string|max:200',
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'address' => 'required|string|max:500',
            'delivery_area' => 'nullable|in:inside_dhaka,outside_dhaka',
            'customer_facebook' => 'required|string|max:200',
            'note' => 'nullable|string|max:1000',
            'advance_payment_last4' => 'nullable|string|size:4',
        ], [
            'phone.regex' => 'সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'customer_facebook.required' => 'আপনার ফেসবুকের আইডির নাম দিন।',
        ]);

        // The category page's inline order form has no delivery-area field —
        // the running site detects it from the address text (same rules as
        // the WordPress plugin: Dhaka-city localities vs outside-Dhaka).
        if (empty($data['delivery_area'])) {
            $data['delivery_area'] = DeliveryAreaDetector::detect($data['address']);
        }

        $phone = $this->normalizePhone($data['phone']);
        if (BlockedPhone::where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'এই নম্বর থেকে অর্ডার করা যাচ্ছে না।'])->withInput();
        }

        $items = $this->normalize($cart->items());
        if ($items->isEmpty()) {
            return redirect('/cart')->with('error', 'আপনার কার্ট খালি।');
        }
        $check = $cart->validateForCheckout();
        if (!$check['ok']) {
            return back()->withErrors(['cart' => $check['errors'][0] ?? 'কার্ট যাচাই করা যায়নি।'])->withInput();
        }

        $totals = $cart->totals($data['delivery_area']);
        $orderKey = Str::random(32);
        // Advance delivery payment is required when ANY selected saree's
        // category demands it (same rule as the running site).
        $advanceRequired = $items->contains(fn ($i) => (bool) ($i->product->category->advance_delivery_required ?? false));

        $order = DB::transaction(function () use ($data, $phone, $items, $totals, $orderKey, $cart, $staffMode, $request, $advanceRequired) {
            $customer = Customer::updateOrCreate(
                ['phone' => $phone],
                ['name' => $data['customer_name'], 'address' => $data['address'],
                 'delivery_area' => $data['delivery_area'], 'facebook' => $data['customer_facebook'] ?? null]
            );

            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'phone' => $phone,
                'customer_facebook' => $data['customer_facebook'] ?? '',
                'order_source' => $staffMode ? 'staff_assisted' : 'website',
                'staff_user_id' => $staffMode ? auth()->id() : null,
                'address' => $data['address'],
                'delivery_area' => $data['delivery_area'],
                'order_key' => $orderKey,
                'note' => $data['note'] ?? null,
                'subtotal' => $totals['subtotal'],
                'delivery_charge' => $totals['delivery_charge'],
                'total' => $totals['total'],
                'advance_payment_required' => $advanceRequired ? 1 : 0,
                'advance_payment_status' => !empty($data['advance_payment_last4']) ? 'pending' : 'not_required',
                'advance_payment_last4' => $data['advance_payment_last4'] ?? null,
                'advance_payment_submitted_at' => !empty($data['advance_payment_last4']) ? now() : null,
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $p = $item->product;
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'snapshot_code' => $p->code,
                    'snapshot_price' => $p->price,
                    'snapshot_category' => $p->category->name ?? '',
                    'snapshot_image_path' => $p->image_path,
                    'quantity' => $item->quantity,
                ]);
                // Hold stock: single-piece -> sold once confirmed path starts; keep reserved until order confirmed/cancelled.
                if (!$p->is_multi_stock) {
                    $p->update(['status' => 'available']); // stays available until admin confirms; reservation already blocks others
                } else {
                    $p->decrement('stock_quantity', $item->quantity);
                    if ($p->fresh()->stock_quantity <= 0) {
                        $p->update(['status' => 'sold']);
                    }
                }
            }

            OrderActivity::create([
                'order_id' => $order->id, 'activity_type' => 'created',
                'message' => 'Order created with '.$items->count().' product(s).',
                'created_by' => $staffMode ? auth()->id() : 0,
            ]);

            $cart->clear();
            return $order;
        });

        // Server-side Purchase (CAPI) — skipped for staff-assisted orders.
        if (!$staffMode) {
            $capi->sendPurchase($order);
        }

        return redirect()->route('thank-you', ['order' => $order->order_key]);
    }

    public function thankYou(Request $request)
    {
        $order = Order::where('order_key', (string) $request->get('order', ''))->with('items')->firstOrFail();
        $staffMode = $request->cookie('lcm_staff_order_mode') === '1' && auth()->check();
        return view('shop.thank-you', compact('order', 'staffMode'));
    }

    /** Convert Bangla / Arabic-Indic digits to ASCII and strip non-digits. */
    protected function normalizePhone(string $phone): string
    {
        $map = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];
        $phone = strtr($phone, $map);
        $phone = preg_replace('/\D+/', '', $phone);
        if (strlen($phone) === 13 && str_starts_with($phone, '88')) {
            $phone = substr($phone, 2);
        }
        return $phone;
    }
}
