@extends('admin.layout')
@section('title', 'Categories')
@section('actions')<a class="btn" href="{{ route('admin.categories.create') }}">+ Add category</a>@endsection
@section('content')
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>Category</th><th>URL id</th><th>Description</th><th class="num">Products</th><th class="num">Order</th><th></th></tr>
    @foreach ($categories as $c)
      <tr>
        <td><strong>{{ $c->label }}</strong></td><td class="small"><a target="_blank" href="{{ url('shop.html?cat='.$c->slug) }}">{{ $c->slug }}</a></td>
        <td class="small muted">{{ $c->description }}</td><td class="num">{{ $c->product_count }}</td><td class="num">{{ $c->sort_order }}</td>
        <td class="actions"><a class="btn btn-o btn-sm" href="{{ route('admin.categories.edit', $c) }}">Edit</a>
          <form class="inline" method="POST" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Delete {{ $c->label }}?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete</button></form></td>
      </tr>
    @endforeach
  </table>
</div>
<p class="hint">Note: the storefront menu links (Skincare → Cleansers, Body &amp; Lip…) are fixed in the site's HTML. New categories appear in the shop filter list automatically.</p>
@endsection
