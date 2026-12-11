<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get()
            ->each(fn ($c) => $c->product_count = $c->products()->count());

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['sort_order' => Category::count()])]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.categories.index')->with('ok', 'Category added.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);
        $old = $category->slug;

        DB::transaction(function () use ($category, $data, $old) {
            $category->update($data);
            if ($old !== $data['slug']) { // keep products pointing at the renamed slug
                foreach (Product::whereJsonContains('categories', $old)->get() as $p) {
                    $p->update(['categories' => array_map(fn ($c) => $c === $old ? $data['slug'] : $c, $p->categories)]);
                }
            }
        });

        return redirect()->route('admin.categories.index')->with('ok', 'Category saved.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Move or edit the products in this category before deleting it.']);
        }
        $category->delete();

        return back()->with('ok', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('label'))]);

        return $request->validate([
            'slug' => ['required', 'max:60', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'label' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]) + ['sort_order' => 0];
    }
}
