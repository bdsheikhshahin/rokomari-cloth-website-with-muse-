<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    use GuardsTables;

    public function index()
    {
        $notice = $this->missingTablesNotice(['categories']);
        $categories = $this->tableExists('categories')
            ? DB::table('categories')->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return view('admin.categories.index', compact('categories', 'notice'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['name']);
        if ($this->tableExists('categories') && DB::table('categories')->where('slug', $data['slug'])->exists()) {
            $data['slug'] .= '-'.Str::random(4);
        }
        $data['created_at'] = now();
        $data['updated_at'] = now();

        if (! $this->tableExists('categories')) {
            return back()->with('error', 'ক্যাটাগরি টেবিল এখনো তৈরি হয়নি।');
        }
        DB::table('categories')->insert($data);

        return redirect()->route('admin.categories.index')->with('status', 'ক্যাটাগরি যোগ হয়েছে।');
    }

    public function edit(int $id)
    {
        $category = DB::table('categories')->where('id', $id)->first();
        abort_if(! $category, 404);

        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validated($request);
        $data['updated_at'] = now();
        DB::table('categories')->where('id', $id)->update($data);

        return redirect()->route('admin.categories.index')->with('status', 'ক্যাটাগরি আপডেট হয়েছে।');
    }

    public function destroy(int $id)
    {
        DB::table('categories')->where('id', $id)->delete();

        return redirect()->route('admin.categories.index')->with('status', 'ক্যাটাগরি মুছে ফেলা হয়েছে।');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code_prefix' => ['required', 'string', 'max:20'],
            'mode' => ['required', 'in:live,shop'],
            'status' => ['required', 'integer', 'in:0,1'],
            'advance_delivery_required' => ['nullable', 'integer', 'in:0,1'],
            'messenger_url' => ['nullable', 'string', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'help_order_title' => ['nullable', 'string', 'max:255'],
            'help_order_video' => ['nullable', 'string', 'max:255'],
            'help_product_title' => ['nullable', 'string', 'max:255'],
            'help_product_video' => ['nullable', 'string', 'max:255'],
            'help_product_text' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }
}
