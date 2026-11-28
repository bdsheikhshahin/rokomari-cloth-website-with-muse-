<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MetaTrackingController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['settings', 'ad_spends', 'meta_events']);
        $settings = [
            'meta_pixel_id' => $this->setting('meta_pixel_id', ''),
            'meta_capi_token' => $this->setting('meta_capi_token', ''),
            'meta_api_version' => $this->setting('meta_api_version', 'v21.0'),
            'meta_test_event_code' => $this->setting('meta_test_event_code', ''),
        ];
        $spends = $this->tableExists('ad_spends')
            ? DB::table('ad_spends')->orderByDesc('date')->limit(60)->get()
            : collect();
        $events = $this->tableExists('meta_events')
            ? DB::table('meta_events')->orderByDesc('created_at')->limit(50)->get()
            : collect();
        $totalSpend = $this->tableExists('ad_spends') ? (float) DB::table('ad_spends')->sum('amount_bdt') : 0;

        return view('admin.meta-tracking.index', compact('settings', 'spends', 'events', 'totalSpend', 'notice'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'meta_pixel_id' => ['nullable', 'string', 'max:50'],
            'meta_capi_token' => ['nullable', 'string'],
            'meta_api_version' => ['nullable', 'string', 'max:20'],
            'meta_test_event_code' => ['nullable', 'string', 'max:100'],
        ]);
        $ok = true;
        foreach ($data as $key => $value) {
            $ok = $this->saveSetting($key, $value) && $ok;
        }

        return back()->with(
            'status',
            $ok ? 'Meta ট্র্যাকিং সেটিংস সংরক্ষিত হয়েছে।' : 'সেটিংস টেবিল এখনো তৈরি হয়নি — সংরক্ষণ করা যায়নি।'
        );
    }

    public function storeSpend(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'source_page' => ['required', 'string', 'max:255'],
            'amount_bdt' => ['required', 'numeric', 'min:0'],
        ]);
        if (! $this->tableExists('ad_spends')) {
            return back()->with('error', 'বিজ্ঞাপন খরচের টেবিল এখনো তৈরি হয়নি।');
        }
        DB::table('ad_spends')->updateOrInsert(
            ['date' => $data['date'], 'source_page' => $data['source_page']],
            ['amount_bdt' => $data['amount_bdt'], 'updated_at' => now(), 'created_at' => now()]
        );

        return back()->with('status', 'বিজ্ঞাপন খরচ সংরক্ষিত হয়েছে।');
    }
}
