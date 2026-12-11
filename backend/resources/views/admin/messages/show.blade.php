@extends('admin.layout')
@section('title', 'Message from '.$msg->name)
@section('actions')
  @if ($wa)<a class="btn btn-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}">Reply on WhatsApp</a>@endif
  @if ($msg->email)<a class="btn btn-o" href="mailto:{{ $msg->email }}?subject={{ rawurlencode('Re: '.$msg->topic) }}">Reply by email</a>@endif
  <a class="btn btn-o" href="{{ route('admin.messages.index') }}">← Messages</a>
@endsection
@section('content')
<div class="card" style="max-width:760px">
  <dl class="kv" style="margin-bottom:16px">
    <dt>Topic</dt><dd>{{ $msg->topic }}</dd>
    <dt>Phone</dt><dd>{{ $msg->phone ?: '—' }}</dd>
    <dt>Email</dt><dd>{{ $msg->email ?: '—' }}</dd>
    <dt>Received</dt><dd>{{ $msg->created_at->format('j M Y, g:i a') }}</dd>
  </dl>
  <p style="white-space:pre-line">{{ $msg->message }}</p>
</div>
<form method="POST" action="{{ route('admin.messages.destroy', $msg) }}" data-confirm="Delete this message?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete</button></form>
@endsection
