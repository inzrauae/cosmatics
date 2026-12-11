@extends('admin.layout')
@section('title', $item->exists ? 'Edit testimonial' : 'Add testimonial')
@section('actions')<a class="btn btn-o" href="{{ route('admin.testimonials.index') }}">← Testimonials</a>@endsection
@section('content')
<form class="card" style="max-width:640px" method="POST" action="{{ $item->exists ? route('admin.testimonials.update', $item) : route('admin.testimonials.store') }}">
  @csrf @if ($item->exists) @method('PUT') @endif
  <div class="row">
    <div class="field"><label>Customer name *</label><input name="name" value="{{ old('name', $item->name) }}" required></div>
    <div class="field"><label>City</label><input name="city" value="{{ old('city', $item->city) }}"></div>
  </div>
  <div class="field"><label>Review *</label><textarea name="text" required maxlength="1000">{{ old('text', $item->text) }}</textarea></div>
  <div class="field"><label>Sort order</label><input type="number" min="0" name="sort_order" value="{{ old('sort_order', $item->sort_order) }}"></div>
  <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))> Show on the home page</label>
  <div><button class="btn" style="margin-top:10px">Save</button></div>
</form>
@endsection
