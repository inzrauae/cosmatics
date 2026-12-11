@extends('admin.layout')
@section('title', $product->exists ? 'Edit: '.$product->full_name : 'Add product')
@section('actions')
  @if ($product->exists)<a class="btn btn-o" target="_blank" href="{{ url('product.html?id='.$product->slug) }}">View in shop ↗</a>@endif
  <a class="btn btn-o" href="{{ route('admin.products.index') }}">← Products</a>
@endsection
@section('content')
@php
  $cats = $product->categories ?? [];
  $main = old('main_category', end($cats) ?: null);
  $extra = old('extra_categories', array_slice($cats, 0, -1));
  $join = fn ($v, $sep = "\n") => is_array($v) ? implode($sep, $v) : (string) $v;
@endphp
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
  @csrf @if ($product->exists) @method('PUT') @endif
  <div class="grid g-main">
    <div>
      <div class="card">
        <h2>Basics</h2>
        <div class="row">
          <div class="field"><label>Brand *</label><input name="brand" value="{{ old('brand', $product->brand) }}" required></div>
          <div class="field"><label>Product name *</label><input name="name" value="{{ old('name', $product->name) }}" required></div>
          <div class="field"><label>Size</label><input name="size" value="{{ old('size', $product->size) }}" placeholder="e.g. 30 ml"></div>
        </div>
        <div class="field"><label>Short description <span class="hint">(shown on cards & search)</span></label><input name="short" value="{{ old('short', $product->short) }}" maxlength="500"></div>
        <div class="field"><label>Full description</label><textarea name="description" rows="5">{{ old('description', $product->description) }}</textarea></div>
        <div class="field"><label>How to use</label><textarea name="how_to">{{ old('how_to', $product->how_to) }}</textarea></div>
        <div class="row">
          <div class="field"><label>Key benefits <span class="hint">(one per line)</span></label><textarea name="benefits">{{ old('benefits', $join($product->benefits)) }}</textarea></div>
          <div class="field"><label>Key ingredients <span class="hint">(one per line)</span></label><textarea name="ingredients">{{ old('ingredients', $join($product->ingredients)) }}</textarea></div>
        </div>
        <div class="field"><label>Skin types <span class="hint">(comma separated — the first one shows on the product card)</span></label><input name="skin" value="{{ old('skin', $join($product->skin, ', ')) }}" placeholder="Dry, Sensitive"></div>
      </div>

      <div class="card">
        <h2>Images</h2>
        @if (! empty($product->images))
          <p class="hint">Untick an image to remove it. The first image is the main one.</p>
          <div class="img-list" style="margin-bottom:14px">
            @foreach ($product->images as $img)
              <label><img src="{{ asset($img) }}" alt=""><input type="checkbox" name="keep_images[]" value="{{ $img }}" checked> keep</label>
            @endforeach
          </div>
        @endif
        <div class="field"><label>Upload images <span class="hint">(JPG, PNG or WebP, up to 4 MB each — square photos look best)</span></label>
          <input type="file" name="new_images[]" accept="image/jpeg,image/png,image/webp" multiple></div>
      </div>
    </div>

    <div>
      <div class="card">
        <h2>Price & stock</h2>
        <div class="field"><label>Price (LKR) *</label><input type="number" name="price" min="0" value="{{ old('price', $product->price) }}" required></div>
        <div class="field"><label>Compare-at price <span class="hint">(crossed-out "was" price)</span></label><input type="number" name="compare_at" min="0" value="{{ old('compare_at', $product->compare_at) }}"></div>
        <div class="field"><label>Stock *</label><input type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required></div>
        <div class="field"><label>Badge <span class="hint">(e.g. Bestseller, New)</span></label><input name="tag" value="{{ old('tag', $product->tag) }}"></div>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Visible in the shop</label>
      </div>
      <div class="card">
        <h2>Categories</h2>
        <div class="field"><label>Main category *</label>
          <select name="main_category" required><option value="">Choose…</option>
            @foreach ($categories as $c)<option value="{{ $c->slug }}" @selected($main === $c->slug)>{{ $c->label }}</option>@endforeach
          </select></div>
        <label>Also show in</label>
        @foreach ($categories as $c)
          <label class="check"><input type="checkbox" name="extra_categories[]" value="{{ $c->slug }}" @checked(in_array($c->slug, $extra))> {{ $c->label }}</label>
        @endforeach
      </div>
      <div class="card">
        <h2>Details</h2>
        <div class="field"><label>URL id <span class="hint">(leave blank to generate)</span></label><input name="slug" value="{{ old('slug', $product->slug) }}" placeholder="brand-product-name"></div>
        <div class="field"><label>Current stock expiry</label><input name="expiry" value="{{ old('expiry', $product->expiry) }}" placeholder="03/2028"></div>
        <div class="field"><label>Country of origin</label><input name="origin" value="{{ old('origin', $product->origin) }}"></div>
        <div class="field"><label>Sort order <span class="hint">(lower shows first)</span></label><input type="number" name="sort_order" min="0" value="{{ old('sort_order', $product->sort_order) }}"></div>
      </div>
      <button class="btn" style="width:100%;justify-content:center">{{ $product->exists ? 'Save product' : 'Create product' }}</button>
    </div>
  </div>
</form>
@if ($product->exists)
  <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Delete {{ $product->full_name }}?" style="margin-top:20px">
    @csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete product</button>
  </form>
@endif
@endsection
