@extends('emails.layout')
@section('body')
<h2 style="margin-top:0">Order {{ $order->order_no }}: {{ $order->status_label }}</h2>
@switch($order->status)
  @case('confirmed')<p>Good news — your order is confirmed and will be packed shortly.</p>@break
  @case('packed')<p>Your products have been checked, sealed and packed.</p>@break
  @case('shipped')<p>Your parcel is on its way and should arrive within {{ $store['deliveryDays'] }}.
    @if($order->courier)<br>Courier: <strong>{{ $order->courier }}</strong>@endif
    @if($order->tracking_no)<br>Tracking number: <strong>{{ $order->tracking_no }}</strong>@endif</p>@break
  @case('delivered')<p>Your order has been delivered. We hope you love it! If anything isn't right, contact us within 48 hours.</p>@break
  @case('cancelled')<p>Your order has been cancelled. If you didn't expect this, please contact us.</p>@break
@endswitch
<p><a href="{{ url('/track.html?order='.$order->order_no) }}">View order status</a></p>
@endsection
