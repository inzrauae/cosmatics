<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /** Uploaded images are stored straight in public/ (no storage:link needed on cPanel). */
    private const UPLOAD_DIR = 'images/products';

    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%$t%")->orWhere('brand', 'like', "%$t%")))
            ->when($request->cat, fn ($q, $c) => $q->whereJsonContains('categories', $c))
            ->when($request->stock === 'low', fn ($q) => $q->where('stock', '<=', 5))
            ->ordered()->paginate(30)->withQueryString();

        return view('admin.products.index', ['products' => $products, 'categories' => Category::orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'stock' => 0, 'sort_order' => (Product::max('sort_order') ?? 0) + 1]),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $product = Product::create($this->validated($request));

        return redirect()->route('admin.products.edit', $product)->with('ok', 'Product created.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', ['product' => $product, 'categories' => Category::orderBy('sort_order')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product));

        return back()->with('ok', 'Product saved.');
    }

    public function destroy(Product $product)
    {
        if (OrderItem::where('product_id', $product->id)->exists()) {
            $product->update(['is_active' => false]);

            return back()->with('ok', 'This product has orders, so it was hidden from the shop instead of deleted.');
        }
        foreach ($product->images ?? [] as $img) {
            $this->deleteUploaded($img);
        }
        $product->delete();

        return redirect()->route('admin.products.index')->with('ok', 'Product deleted.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('brand') . ' ' . $request->input('name'))]);

        $v = $request->validate([
            'slug' => ['required', 'max:190', Rule::unique('products', 'slug')->ignore($product?->id)],
            'brand' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:190'],
            'size' => ['nullable', 'string', 'max:50'],
            'short' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'compare_at' => ['nullable', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'tag' => ['nullable', 'string', 'max:40'],
            'main_category' => ['required', Rule::exists('categories', 'slug')],
            'extra_categories' => ['array'],
            'extra_categories.*' => [Rule::exists('categories', 'slug')],
            'skin' => ['nullable', 'string', 'max:1000'],
            'benefits' => ['nullable', 'string', 'max:3000'],
            'ingredients' => ['nullable', 'string', 'max:3000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'how_to' => ['nullable', 'string', 'max:5000'],
            'expiry' => ['nullable', 'string', 'max:20'],
            'origin' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'keep_images' => ['array'],
            'keep_images.*' => ['string'],
            'new_images' => ['array', 'max:10'],
            'new_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $lines = fn ($s) => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $s))));

        // Images: keep the ones still ticked (in their order), add new uploads after them.
        $old = $product?->images ?? [];
        $keep = array_values(array_intersect($request->input('keep_images', []), $old));
        foreach (array_diff($old, $keep) as $removed) {
            $this->deleteUploaded($removed);
        }
        foreach ($request->file('new_images', []) as $file) {
            File::ensureDirectoryExists(public_path(self::UPLOAD_DIR));
            $name = $v['slug'] . '-' . Str::lower(Str::random(6)) . '.' . $file->extension();
            $file->move(public_path(self::UPLOAD_DIR), $name);
            $keep[] = self::UPLOAD_DIR . '/' . $name;
        }

        // Category order matters to the storefront: the last one is the "main" category.
        $cats = array_values(array_diff($v['extra_categories'] ?? [], [$v['main_category']]));
        $cats[] = $v['main_category'];

        return [
            'slug' => $v['slug'],
            'brand' => $v['brand'],
            'name' => $v['name'],
            'size' => $v['size'] ?? null,
            'short' => $v['short'] ?? null,
            'price' => $v['price'],
            'compare_at' => $v['compare_at'] ?? null,
            'stock' => $v['stock'],
            'tag' => $v['tag'] ?? null,
            'images' => $keep,
            'categories' => $cats,
            'skin' => array_values(array_filter(array_map('trim', explode(',', (string) ($v['skin'] ?? ''))))),
            'benefits' => $lines($v['benefits'] ?? ''),
            'ingredients' => $lines($v['ingredients'] ?? ''),
            'description' => $v['description'] ?? null,
            'how_to' => $v['how_to'] ?? null,
            'expiry' => $v['expiry'] ?? null,
            'origin' => $v['origin'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $v['sort_order'] ?? 0,
        ];
    }

    private function deleteUploaded(string $path): void
    {
        // Only delete files this admin uploaded, never the original theme images.
        if (str_starts_with($path, self::UPLOAD_DIR . '/') && ! str_contains($path, '..')) {
            File::delete(public_path($path));
        }
    }
}
