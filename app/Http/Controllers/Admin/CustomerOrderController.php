<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;

class CustomerOrderController extends Controller
{
    /**
     * Staff mode: set the lcm_staff_order_mode cookie for 2 hours and send
     * the staff member to the shop home to place an order for a customer.
     * Staff-assisted orders are excluded from Meta tracking (plan §2.5).
     */
    public function start()
    {
        return redirect('/')->withCookie(Cookie::make('lcm_staff_order_mode', '1', 120));
    }

    public function exit()
    {
        return redirect()->route('admin.dashboard')->withCookie(Cookie::forget('lcm_staff_order_mode'));
    }
}
