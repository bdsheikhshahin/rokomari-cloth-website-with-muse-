<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['reservations', 'products']);
        $reservations = collect();
        if ($this->tableExists('reservations')) {
            $q = DB::table('reservations')->orderBy('expires_at');
            if ($this->tableExists('products')) {
                $q->leftJoin('products', 'products.id', '=', 'reservations.product_id')
                    ->select('reservations.*', 'products.code as product_code', 'products.price as product_price', 'products.status as product_status');
            }
            $reservations = $q->get();
        }

        return view('admin.reservations.index', compact('reservations', 'notice'));
    }

    public function release(int $id)
    {
        if ($this->tableExists('reservations')) {
            DB::table('reservations')->where('id', $id)->delete();
        }

        return back()->with('status', 'রিজার্ভেশন ছেড়ে দেওয়া হয়েছে — প্রোডাক্ট আবার available।');
    }

    /** Mark the reserved product as sold and drop the reservation. */
    public function markSold(int $id)
    {
        if (! $this->tableExists('reservations')) {
            return back()->with('error', 'রিজার্ভেশন টেবিল এখনো তৈরি হয়নি।');
        }
        $reservation = DB::table('reservations')->where('id', $id)->first();
        abort_if(! $reservation, 404);

        DB::transaction(function () use ($reservation) {
            if ($this->tableExists('products')) {
                DB::table('products')->where('id', $reservation->product_id)->update([
                    'status' => 'sold', 'stock_quantity' => 0, 'updated_at' => now(),
                ]);
            }
            DB::table('reservations')->where('id', $reservation->id)->delete();
        });

        return back()->with('status', 'প্রোডাক্ট sold হিসেবে চিহ্নিত হয়েছে।');
    }
}
