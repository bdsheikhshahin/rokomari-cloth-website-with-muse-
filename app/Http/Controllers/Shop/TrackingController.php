<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function show(Request $request)
    {
        $order = null;
        if ($request->filled('order_id') && $request->filled('phone')) {
            $phone = preg_replace('/\D+/', '', strtr((string) $request->phone, [
                '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
                '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
            ]));
            $order = Order::with('items')->where('id', (int) $request->order_id)->where('phone', $phone)->first();
            if (!$order) {
                return view('shop.track', ['order' => null, 'notFound' => true]);
            }
        }
        return view('shop.track', compact('order'));
    }
}
