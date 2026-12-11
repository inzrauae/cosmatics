<table width="100%" cellpadding="6" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:12px 0">
  @foreach ($order->items as $i)
  <tr style="border-bottom:1px solid #eee"><td>{{ $i->name }} ({{ $i->size }}) × {{ $i->qty }}</td><td align="right">LKR {{ number_format($i->line_total) }}</td></tr>
  @endforeach
  <tr><td>Subtotal</td><td align="right">LKR {{ number_format($order->subtotal) }}</td></tr>
  @if ($order->discount)<tr><td>Discount ({{ $order->promo_code }})</td><td align="right">− LKR {{ number_format($order->discount) }}</td></tr>@endif
  <tr><td>Delivery</td><td align="right">{{ $order->shipping ? 'LKR '.number_format($order->shipping) : 'Free' }}</td></tr>
  <tr><td><strong>Total</strong></td><td align="right"><strong>LKR {{ number_format($order->total) }}</strong></td></tr>
</table>
