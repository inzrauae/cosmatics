@extends('admin.layout')
@section('title', 'Newsletter subscribers')
@section('actions')<a class="btn btn-o" href="{{ route('admin.subscribers.export') }}">Export CSV</a>@endsection
@section('content')
<p class="hint">Export the list to import into Mailchimp, Brevo or similar.</p>
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>Email</th><th>Subscribed</th><th></th></tr>
    @forelse ($subscribers as $s)
      <tr><td>{{ $s->email }}</td><td class="small muted">{{ $s->created_at->format('j M Y') }}</td>
        <td><form class="inline" method="POST" action="{{ route('admin.subscribers.destroy', $s) }}" data-confirm="Remove {{ $s->email }}?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Remove</button></form></td></tr>
    @empty
      <tr><td colspan="3" class="empty">No subscribers yet.</td></tr>
    @endforelse
  </table>
  {{ $subscribers->links() }}
</div>
@endsection
