@extends('admin.layout')
@section('title', 'Products')
@section('actions')<a class="btn" href="{{ route('admin.products.create') }}">+ Add product</a>@endsection
@section('content')
<form class="filters" method="GET">
  <div><label>Search</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Name or brand"></div>
  <div><label>Category</label><select name="cat"><option value="">All</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('cat') === $c->slug)>{{ $c->label }}</option>@endforeach</select></div>
  <div><label>Stock</label><select name="stock"><option value="">Any</option><option value="low" @selected(request('stock') === 'low')>5 or fewer</option></select></div>
  <button class="btn">Filter</button>
</form>
<div class="card" style="padding:8px 12px">
  <div class="table-wrap"><table class="t">
    <tr><th></th><th>Product</th><th>Categories</th><th class="num">Price</th><th class="num">Stock</th><th>Shop</th><th></th></tr>
    @forelse ($products as $p)
      <tr>
        <td><img class="thumb" src="{{ asset($p->images[0] ?? 'icons/icon-192.png') }}" alt=""></td>
        <td><a href="{{ route('admin.products.edit', $p) }}"><strong>{{ $p->full_name }}</strong></a><br><span class="muted small">{{ $p->size }} @if($p->tag)· {{ $p->tag }}@endif</span></td>
        <td class="small">{{ implode(', ', $p->categories ?? []) }}</td>
        <td class="num">LKR {{ number_format($p->price) }}@if($p->compare_at)<br><s class="muted small">{{ number_format($p->compare_at) }}</s>@endif</td>
        <td class="num"><span class="badge {{ $p->stock <= 0 ? 's-cancelled' : ($p->stock <= 5 ? 'b-warn' : 'b-on') }}">{{ $p->stock }}</span></td>
        <td><span class="badge {{ $p->is_active ? 'b-on' : 'b-off' }}">{{ $p->is_active ? 'Visible' : 'Hidden' }}</span></td>
        <td class="actions"><a class="btn btn-o btn-sm" href="{{ route('admin.products.edit', $p) }}">Edit</a>
          <a class="btn btn-o btn-sm" target="_blank" href="{{ url('product.html?id='.$p->slug) }}">View</a></td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">No products found.</td></tr>
    @endforelse
  </table></div>
  {{ $products->links() }}
</div>
@endsection
