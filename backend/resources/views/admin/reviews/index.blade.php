@extends('admin.layout')
@section('title', 'Product reviews')
@section('content')
<div class="actions" style="margin-bottom:14px">
  @foreach (['' => 'Waiting for approval', 'approved' => 'Published', 'all' => 'All'] as $k => $l)
    <a class="badge {{ (string) request('show') === $k ? 'b-on' : '' }}" href="{{ route('admin.reviews.index', $k ? ['show' => $k] : []) }}">{{ $l }}</a>
  @endforeach
</div>
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>Product</th><th>Review</th><th>Date</th><th></th></tr>
    @forelse ($reviews as $r)
      <tr>
        <td class="small">{{ $r->product?->full_name }}</td>
        <td><span class="stars">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</span> <strong>{{ $r->title }}</strong><br>
          <span class="small">{{ $r->text }}</span><br><span class="muted small">— {{ $r->name }}</span></td>
        <td class="small muted">{{ $r->created_at->format('j M Y') }}</td>
        <td class="actions">
          <form class="inline" method="POST" action="{{ route('admin.reviews.update', $r) }}">@csrf @method('PUT')
            <input type="hidden" name="is_approved" value="{{ $r->is_approved ? 0 : 1 }}">
            <button class="btn btn-sm {{ $r->is_approved ? 'btn-o' : '' }}">{{ $r->is_approved ? 'Hide' : 'Publish' }}</button></form>
          <form class="inline" method="POST" action="{{ route('admin.reviews.destroy', $r) }}" data-confirm="Delete this review?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty">Nothing here.</td></tr>
    @endforelse
  </table>
  {{ $reviews->links() }}
</div>
@endsection
