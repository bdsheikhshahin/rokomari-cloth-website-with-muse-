<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LotController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['lots', 'products']);
        $lots = $this->tableExists('lots') ? DB::table('lots')->orderBy('lot_no')->get() : collect();
        if ($this->tableExists('products')) {
            foreach ($lots as $lot) {
                $lot->product_count = DB::table('products')->where('lot_id', $lot->id)->count();
                $lot->sold_count = DB::table('products')->where('lot_id', $lot->id)->where('status', 'sold')->count();
            }
        }
        $categories = $this->tableExists('categories') ? DB::table('categories')->orderBy('name')->get() : collect();

        return view('admin.lots.index', compact('lots', 'categories', 'notice'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lot_no' => ['required', 'string', 'max:50'],
            'category_id' => ['required', 'integer'],
        ]);
        if (! $this->tableExists('lots')) {
            return back()->with('error', 'লট টেবিল এখনো তৈরি হয়নি।');
        }
        if (DB::table('lots')->where('lot_no', $data['lot_no'])->exists()) {
            return back()->withErrors(['lot_no' => 'এই লট নম্বরটি আগেই আছে।'])->onlyInput('lot_no');
        }
        DB::table('lots')->insert([
            'lot_no' => $data['lot_no'], 'category_id' => $data['category_id'],
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('admin.lots.index')->with('status', 'লট তৈরি হয়েছে (ড্রাফট)।');
    }

    public function publish(int $id)
    {
        $lot = DB::table('lots')->where('id', $id)->first();
        abort_if(! $lot, 404);
        DB::table('lots')->where('id', $id)->update([
            'status' => 'published', 'published_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'লট '.$lot->lot_no.' পাবলিশ হয়েছে।');
    }

    public function unpublish(int $id)
    {
        $lot = DB::table('lots')->where('id', $id)->first();
        abort_if(! $lot, 404);
        DB::table('lots')->where('id', $id)->update([
            'status' => 'draft', 'published_at' => null, 'updated_at' => now(),
        ]);

        return back()->with('status', 'লট '.$lot->lot_no.' ড্রাফটে ফেরত নেওয়া হয়েছে।');
    }

    public function destroy(int $id)
    {
        DB::table('lots')->where('id', $id)->delete();

        return redirect()->route('admin.lots.index')->with('status', 'লট মুছে ফেলা হয়েছে।');
    }
}
