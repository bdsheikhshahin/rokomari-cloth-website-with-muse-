<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MessengerOrderController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['orders', 'products']);
        $orders = $this->tableExists('orders')
            ? DB::table('orders')->where('order_source', 'messenger')->orderByDesc('created_at')->paginate(20)
            : collect();

        return view('admin.messenger-orders.index', compact('orders', 'notice'));
    }

    /** Parse pasted Messenger text, show the parsed result for confirmation. */
    public function parse(Request $request)
    {
        $data = $request->validate(['raw_text' => ['required', 'string']]);
        $parsed = $this->parseText($data['raw_text']);

        $products = collect();
        if ($parsed['codes'] && $this->tableExists('products')) {
            $products = DB::table('products')->whereIn('code', $parsed['codes'])->get();
        }

        return view('admin.messenger-orders.index', [
            'orders' => $this->tableExists('orders')
                ? DB::table('orders')->where('order_source', 'messenger')->orderByDesc('created_at')->paginate(20)
                : collect(),
            'notice' => $this->missingTablesNotice(['orders', 'products']),
            'rawText' => $data['raw_text'],
            'parsed' => $parsed,
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'raw_text' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'delivery_area' => ['nullable', 'string', 'max:50'],
            'codes' => ['nullable', 'array'],
            'codes.*' => ['string'],
            'note' => ['nullable', 'string'],
        ]);

        if (! $this->tableExists('orders')) {
            return back()->with('error', 'অর্ডার টেবিল এখনো তৈরি হয়নি।');
        }

        $phone = $this->normalizeDigits($data['phone']);
        $codes = array_values(array_unique(array_filter($data['codes'] ?? [])));
        $items = [];
        $subtotal = 0;
        if ($codes && $this->tableExists('products')) {
            foreach (DB::table('products')->whereIn('code', $codes)->get() as $p) {
                $items[] = $p;
                $subtotal += (float) $p->price;
            }
        }
        $inside = ($data['delivery_area'] ?? 'inside') === 'inside';
        $delivery = (float) ($this->setting($inside ? 'delivery_inside_dhaka' : 'delivery_outside_dhaka', $inside ? 80 : 150) ?? ($inside ? 80 : 150));
        $orderKey = 'MSG-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4));

        $orderId = DB::table('orders')->insertGetId([
            'customer_name' => $data['name'],
            'phone' => $phone,
            'customer_facebook' => null,
            'order_source' => 'messenger',
            'staff_user_id' => auth()->id(),
            'messenger_raw_text' => $data['raw_text'],
            'address' => $data['address'] ?? '',
            'delivery_area' => $data['delivery_area'] ?? 'inside',
            'order_key' => $orderKey,
            'note' => $data['note'] ?? null,
            'subtotal' => $subtotal,
            'delivery_charge' => $items ? $delivery : 0,
            'manual_adjustment' => 0,
            'total' => $subtotal + ($items ? $delivery : 0),
            'advance_payment_required' => 0,
            'advance_payment_status' => 'not_required',
            'courier_type' => '',
            'courier_status' => '',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($items && $this->tableExists('order_items')) {
            foreach ($items as $p) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $p->id,
                    'snapshot_code' => $p->code,
                    'snapshot_price' => $p->price,
                    'snapshot_category' => $this->tableExists('categories')
                        ? (string) (DB::table('categories')->where('id', $p->category_id)->value('name') ?? '')
                        : '',
                    'snapshot_image_path' => $p->image_path,
                    'quantity' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        $this->logActivity($orderId, 'created', 'Messenger থেকে অর্ডার তৈরি হয়েছে।');

        return redirect()->route('admin.orders.show', $orderId)->with('status', 'Messenger অর্ডার তৈরি হয়েছে ('.$orderKey.')।');
    }

    /**
     * Uses MessengerOrderParser when Agent B has built it; otherwise the
     * built-in Bangla-digit normaliser fallback below.
     */
    public function parseText(string $raw): array
    {
        if (class_exists(\App\Services\MessengerOrderParser::class)) {
            $parser = app(\App\Services\MessengerOrderParser::class);
            $parsed = $parser->parse($raw);
            $parsed['codes'] = $parsed['codes'] ?? [];
            return $parsed;
        }

        $text = $this->normalizeDigits($raw);
        $phone = null;
        if (preg_match('/(01[3-9]\d{8})/', $text, $m)) {
            $phone = $m[1];
        }
        $codes = [];
        if (preg_match_all('/\b([A-Z]{2,5}-?\d{1,4})\b/i', $text, $m)) {
            $codes = array_values(array_unique(array_map(fn ($c) => strtoupper($c), $m[1])));
        }
        $address = null;
        if ($phone) {
            $pos = strpos($text, $phone);
            $after = trim(substr($text, $pos + strlen($phone)));
            $address = $after !== '' ? $after : null;
        }

        return ['name' => null, 'phone' => $phone, 'address' => $address, 'codes' => $codes, 'note' => $raw];
    }

    /** Bangla (০-৯) and Arabic-Indic digits → 0-9. */
    protected function normalizeDigits(string $text): string
    {
        $bangla = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace(array_merge($bangla, $arabic), array_merge($latin, $latin), $text);
    }
}
