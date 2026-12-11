@extends('admin.layout')
@section('title', 'Testimonials')
@section('actions')<a class="btn" href="{{ route('admin.testimonials.create') }}">+ Add testimonial</a>@endsection
@section('content')
<p class="hint">Shown in "Loved by Our Customers" on the home page. Only use real reviews, with the customer's permission. The section is hidden when none are visible.</p>
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>Customer</th><th>Text</th><th>Status</th><th class="num">Order</th><th></th></tr>
    @forelse ($items as $t)
      <tr>
        <td><strong>{{ $t->name }}</strong><br><span class="muted small">{{ $t->city }}</span></td>
        <td class="small">{{ \Illuminate\Support\Str::limit($t->text, 140) }}</td>
        <td><span class="badge {{ $t->is_active ? 'b-on' : 'b-off' }}">{{ $t->is_active ? 'Visible' : 'Hidden' }}</span></td>
        <td class="num">{{ $t->sort_order }}</td>
        <td class="actions"><a class="btn btn-o btn-sm" href="{{ route('admin.testimonials.edit', $t) }}">Edit</a>
          <form class="inline" method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" data-confirm="Delete this testimonial?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete</button></form></td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">No testimonials yet.</td></tr>
    @endforelse
  </table>
</div>
@endsection
