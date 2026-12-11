@extends('emails.layout')
@section('body')
<h2 style="margin-top:0">Thank you, {{ strtok($order->customer_name, ' ') }}!</h2>
<p>We've received your order <strong>{{ $order->order_no }}</strong>. We'll contact you within {{ $store['confirmWithinHours'] }} hours to confirm it.</p>
@include('emails._items')
<p>Delivering to: {{ $order->address }}, {{ $order->city }}, {{ $order->district }}<br>Payment: {{ $order->payment_method }}</p>
@if ($order->payment_method === 'Bank Transfer')
<p>Please transfer <strong>LKR {{ number_format($order->total) }}</strong> to <strong>{{ $store['bank']['accountName'] }} · {{ $store['bank']['accountNo'] }}</strong> ({{ $store['bank']['bank'] }} — {{ $store['bank']['branch'] }}) using <strong>{{ $order->order_no }}</strong> as the reference.</p>
@endif
<p><a href="{{ url('/track.html?order='.$order->order_no) }}">Track your order</a></p>
@endsection
