<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourierAccountController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['courier_accounts']);
        $accounts = $this->tableExists('courier_accounts')
            ? DB::table('courier_accounts')->orderBy('provider')->orderBy('name')->get()
            : collect();

        return view('admin.courier-accounts.index', compact('accounts', 'notice'));
    }

    public function create()
    {
        return view('admin.courier-accounts.form', ['account' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! $this->tableExists('courier_accounts')) {
            return back()->with('error', 'কুরিয়ার অ্যাকাউন্ট টেবিল এখনো তৈরি হয়নি।');
        }
        $data['created_at'] = now();
        $data['updated_at'] = now();
        DB::table('courier_accounts')->insert($data);

        return redirect()->route('admin.courier-accounts.index')->with('status', 'কুরিয়ার অ্যাকাউন্ট যোগ হয়েছে।');
    }

    public function edit(int $id)
    {
        $account = DB::table('courier_accounts')->where('id', $id)->first();
        abort_if(! $account, 404);

        return view('admin.courier-accounts.form', compact('account'));
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validated($request);
        $data['updated_at'] = now();
        DB::table('courier_accounts')->where('id', $id)->update($data);

        return redirect()->route('admin.courier-accounts.index')->with('status', 'কুরিয়ার অ্যাকাউন্ট আপডেট হয়েছে।');
    }

    public function destroy(int $id)
    {
        DB::table('courier_accounts')->where('id', $id)->delete();

        return redirect()->route('admin.courier-accounts.index')->with('status', 'কুরিয়ার অ্যাকাউন্ট মুছে ফেলা হয়েছে।');
    }

    /** Test connection: probes the provider service when it exists; otherwise a clear notice. */
    public function test(int $id)
    {
        $account = DB::table('courier_accounts')->where('id', $id)->first();
        abort_if(! $account, 404);

        if ($account->provider === 'steadfast'
            && class_exists(\App\Services\SteadfastService::class)
            && class_exists(\App\Models\CourierAccount::class)) {
            $service = app(\App\Services\SteadfastService::class);
            $result = method_exists($service, 'getBalance')
                ? $service->getBalance(\App\Models\CourierAccount::find($id))
                : ['ok' => false, 'error' => 'getBalance নেই'];
            return back()->with(
                ! empty($result['ok']) ? 'status' : 'error',
                ! empty($result['ok'])
                    ? 'সংযোগ ঠিক আছে — Steadfast সাড়া দিয়েছে।'
                    : 'সংযোগ পরীক্ষা ব্যর্থ: '.($result['error'] ?? 'অজানা ত্রুটি')
            );
        }

        return back()->with('error', 'টেস্ট সংযোগ এখনো তৈরি হয়নি (SteadfastService — Agent B) — অ্যাকাউন্টটি সংরক্ষিত আছে, কী/সিক্রেট ঠিক আছে কিনা যাচাই করে নিন।');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'in:steadfast,sundarban,pathao,redx'],
            'api_key' => ['nullable', 'string'],
            'secret_key' => ['nullable', 'string'],
            'base_url' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'integer', 'in:0,1'],
        ]);
    }
}
