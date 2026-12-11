@extends('admin.layout')
@section('title', $category->exists ? 'Edit category' : 'Add category')
@section('actions')<a class="btn btn-o" href="{{ route('admin.categories.index') }}">← Categories</a>@endsection
@section('content')
<form class="card" style="max-width:640px" method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
  @csrf @if ($category->exists) @method('PUT') @endif
  <div class="field"><label>Name *</label><input name="label" value="{{ old('label', $category->label) }}" required></div>
  <div class="field"><label>URL id <span class="hint">(used in shop.html?cat=… — leave blank to generate)</span></label><input name="slug" value="{{ old('slug', $category->slug) }}"></div>
  <div class="field"><label>Description</label><textarea name="description">{{ old('description', $category->description) }}</textarea></div>
  <div class="field"><label>Sort order</label><input type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order) }}"></div>
  <button class="btn">Save</button>
</form>
@endsection
