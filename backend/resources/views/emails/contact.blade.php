@extends('emails.layout')
@section('body')
<h2 style="margin-top:0">New message: {{ $msg->topic }}</h2>
<p><strong>{{ $msg->name }}</strong> @if($msg->phone)· {{ $msg->phone }}@endif @if($msg->email)· {{ $msg->email }}@endif</p>
<p style="white-space:pre-line">{{ $msg->message }}</p>
<p><a href="{{ url('/admin/messages') }}">Open messages in admin</a></p>
@endsection
