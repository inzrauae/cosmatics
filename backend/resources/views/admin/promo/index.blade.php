@extends('admin.layout')
@section('title', 'Promo codes')
@section('actions')<a class="btn" href="{{ route('admin.promo-codes.create') }}">+ Add code</a>@endsection
@section('content')
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>Code</th><th class="num">Discount</th><th>Expires</th><th class="num">Used</th><th>Status</th><th></th></tr>
    @forelse ($codes as $c)
      <tr>
        <td><strong>{{ $c->code }}</strong></td><td class="num">{{ $c->percent }}%</td>
        <td class="small">{{ $c->expires_at?->format('j M Y') ?? 'Never' }}</td>
        <td class="num">{{ $c->used_count }}{{ $c->max_uses ? ' / '.$c->max_uses : '' }}</td>
        <td><span class="badge {{ $c->is_active ? 'b-on' : 'b-off' }}">{{ $c->is_active ? 'Active' : 'Off' }}</span></td>
        <td class="actions"><a class="btn btn-o btn-sm" href="{{ route('admin.promo-codes.edit', $c) }}">Edit</a>
          <form class="inline" method="POST" action="{{ route('admin.promo-codes.destroy', $c) }}" data-confirm="Delete {{ $c->code }}?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete</button></form></td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">No promo codes.</td></tr>
    @endforelse
  </table>
</div>
<p class="hint">Customers enter codes in their bag. The discount is checked again on the server when the order is placed.</p>
@endsection
