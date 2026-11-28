<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\GuardsTables;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    use GuardsTables;

    public function index(Request $request)
    {
        $notice = $this->missingTablesNotice(['products', 'categories', 'lots']);
        $categoryId = $request->input('category_id');
        $lotId = $request->input('lot_id');
        $status = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        $products = collect();
        if ($this->tableExists('products')) {
            $q = DB::table('products')->orderBy('code');
            if ($categoryId) {
                $q->where('category_id', $categoryId);
            }
            if ($lotId) {
                $q->where('lot_id', $lotId);
            }
            if ($status) {
                $q->where('status', $status);
            }
            if ($search !== '') {
                $q->where('code', 'like', '%'.$search.'%');
            }
            $products = $q->paginate(50)->withQueryString();
        }
        $categories = $this->tableExists('categories') ? DB::table('categories')->orderBy('name')->get() : collect();
        $lots = $this->tableExists('lots') ? DB::table('lots')->orderBy('lot_no')->get() : collect();

        return view('admin.products.index', compact('products', 'categories', 'lots', 'notice', 'categoryId', 'lotId', 'status', 'search'));
    }

    public function create()
    {
        $categories = $this->tableExists('categories') ? DB::table('categories')->orderBy('name')->get() : collect();
        $lots = $this->tableExists('lots') ? DB::table('lots')->orderBy('lot_no')->get() : collect();

        return view('admin.products.form', ['product' => null, 'categories' => $categories, 'lots' => $lots]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! $this->tableExists('products')) {
            return back()->with('error', 'প্রোডাক্ট টেবিল এখনো তৈরি হয়নি।');
        }
        $category = DB::table('categories')->where('id', $data['category_id'])->first();
        if (! $data['code']) {
            $data['code'] = $this->nextCode((int) $data['category_id'], $category->code_prefix ?? 'PRD');
        }
        $data['lot_no'] = $data['lot_id'] && $this->tableExists('lots')
            ? (string) (DB::table('lots')->where('id', $data['lot_id'])->value('lot_no') ?? '')
            : ($data['lot_no'] ?? '');
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        $data['created_at'] = now();
        $data['updated_at'] = now();
        DB::table('products')->insert($data);

        return redirect()->route('admin.products.index')->with('status', 'প্রোডাক্ট যোগ হয়েছে ('.$data['code'].')।');
    }

    public function edit(int $id)
    {
        $product = DB::table('products')->where('id', $id)->first();
        abort_if(! $product, 404);
        $categories = $this->tableExists('categories') ? DB::table('categories')->orderBy('name')->get() : collect();
        $lots = $this->tableExists('lots') ? DB::table('lots')->orderBy('lot_no')->get() : collect();

        return view('admin.products.form', compact('product', 'categories', 'lots'));
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        $data['updated_at'] = now();
        DB::table('products')->where('id', $id)->update($data);

        return redirect()->route('admin.products.index')->with('status', 'প্রোডাক্ট আপডেট হয়েছে।');
    }

    public function destroy(int $id)
    {
        DB::table('products')->where('id', $id)->delete();

        return redirect()->route('admin.products.index')->with('status', 'প্রোডাক্ট মুছে ফেলা হয়েছে।');
    }

    /** Bulk upload page: multiple images → auto codes. */
    public function bulkForm()
    {
        $categories = $this->tableExists('categories') ? DB::table('categories')->orderBy('name')->get() : collect();
        $lots = $this->tableExists('lots') ? DB::table('lots')->orderBy('lot_no')->get() : collect();
        $notice = $this->missingTablesNotice(['products', 'categories']);

        return view('admin.products.bulk', compact('categories', 'lots', 'notice'));
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'category_id' => ['required', 'integer'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'lot_id' => ['nullable', 'integer'],
            'stock_quantity' => ['nullable', 'integer', 'min:1'],
            'is_multi_stock' => ['nullable', 'integer', 'in:0,1'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['image', 'max:5120'],
        ]);

        if (! $this->tableExists('products') || ! $this->tableExists('categories')) {
            return back()->with('error', 'প্রোডাক্ট/ক্যাটাগরি টেবিল এখনো তৈরি হয়নি।');
        }

        $category = DB::table('categories')->where('id', $request->input('category_id'))->first();
        abort_if(! $category, 404);
        $lotNo = '';
        if ($request->filled('lot_id') && $this->tableExists('lots')) {
            $lotNo = (string) (DB::table('lots')->where('id', $request->input('lot_id'))->value('lot_no') ?? '');
        }

        $created = [];
        foreach ($request->file('images') as $file) {
            $code = $this->nextCode((int) $category->id, $category->code_prefix);
            $path = $file->store('products', 'public');
            DB::table('products')->insert([
                'category_id' => $category->id,
                'lot_id' => $request->input('lot_id'),
                'lot_no' => $lotNo,
                'code' => $code,
                'price' => $request->input('price'),
                'cost_price' => $request->input('cost_price', 0),
                'stock_quantity' => $request->input('stock_quantity', 1),
                'is_multi_stock' => $request->input('is_multi_stock', 0),
                'image_path' => $path,
                'status' => 'available',
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created[] = $code;
        }

        return redirect()->route('admin.products.index', ['category_id' => $category->id])
            ->with('status', count($created).'টি প্রোডাক্ট যোগ হয়েছে: '.implode(', ', $created));
    }

    /** Next auto code for a category: prefix + next number (e.g. TAN-001). */
    protected function nextCode(int $categoryId, string $prefix): string
    {
        $max = 0;
        $codes = DB::table('products')->where('category_id', $categoryId)->pluck('code');
        foreach ($codes as $code) {
            if (preg_match('/(\d+)\s*$/', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix.'-'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'lot_id' => ['nullable', 'integer'],
            'lot_no' => ['nullable', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'is_multi_stock' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['required', 'in:available,sold,hidden'],
            'sort_order' => ['nullable', 'integer'],
        ]);
        $data['lot_id'] = $data['lot_id'] ?: null;
        $data['code'] = $data['code'] ?: null;
        $data['cost_price'] = $data['cost_price'] ?? 0;
        $data['is_multi_stock'] = $data['is_multi_stock'] ?? 0;
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
