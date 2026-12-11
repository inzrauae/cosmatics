@extends('admin.layout')
@section('title', 'Messages')
@section('content')
<div class="card" style="padding:8px 12px">
  <table class="t">
    <tr><th>From</th><th>Topic</th><th>Message</th><th>Received</th></tr>
    @forelse ($messages as $m)
      <tr class="{{ $m->is_read ? '' : 'unread' }}">
        <td><a href="{{ route('admin.messages.show', $m) }}">{{ $m->name }}</a><br><span class="muted small">{{ $m->phone ?: $m->email }}</span></td>
        <td class="small">{{ $m->topic }}</td>
        <td class="small">{{ \Illuminate\Support\Str::limit($m->message, 110) }}</td>
        <td class="small muted">{{ $m->created_at->diffForHumans() }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="empty">No messages yet.</td></tr>
    @endforelse
  </table>
  {{ $messages->links() }}
</div>
@endsection
