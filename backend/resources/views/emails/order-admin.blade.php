@extends('emails.layout')
@section('body')
<h2 style="margin-top:0">New order {{ $order->order_no }}</h2>
<p><strong>{{ $order->customer_name }}</strong> · {{ $order->phone }} @if($order->email)· {{ $order->email }}@endif<br>
{{ $order->address }}, {{ $order->city }}, {{ $order->district }}<br>
Payment: {{ $order->payment_method }}</p>
@if ($order->notes)<p><em>Notes:</em> {{ $order->notes }}</p>@endif
@include('emails._items')
<p><a href="{{ url('/admin/orders/'.$order->id) }}" style="background:#4b5b33;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none">Open in admin</a></p>
@endsection
