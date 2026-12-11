@extends('admin.layout')
@section('title', $code->exists ? 'Edit promo code' : 'Add promo code')
@section('actions')<a class="btn btn-o" href="{{ route('admin.promo-codes.index') }}">← Promo codes</a>@endsection
@section('content')
<form class="card" style="max-width:640px" method="POST" action="{{ $code->exists ? route('admin.promo-codes.update', $code) : route('admin.promo-codes.store') }}">
  @csrf @if ($code->exists) @method('PUT') @endif
  <div class="row">
    <div class="field"><label>Code *</label><input name="code" value="{{ old('code', $code->code) }}" required style="text-transform:uppercase"></div>
    <div class="field"><label>Discount % *</label><input type="number" name="percent" min="1" max="90" value="{{ old('percent', $code->percent) }}" required></div>
  </div>
  <div class="row">
    <div class="field"><label>Expires on <span class="hint">(optional)</span></label><input type="date" name="expires_at" value="{{ old('expires_at', $code->expires_at?->toDateString()) }}"></div>
    <div class="field"><label>Max uses <span class="hint">(optional)</span></label><input type="number" min="1" name="max_uses" value="{{ old('max_uses', $code->max_uses) }}"></div>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $code->is_active))> Active</label>
  <div><button class="btn" style="margin-top:10px">Save</button></div>
</form>
@endsection
