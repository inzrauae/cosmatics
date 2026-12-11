<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Packing slip {{ $order->order_no }}</title>
<style>
  body { font-family: Arial, sans-serif; color: #222; margin: 30px; font-size: 14px; }
  h1 { font-size: 22px; margin: 0 0 4px; } .muted { color: #666; }
  .top { display: flex; justify-content: space-between; border-bottom: 2px solid #4b5b33; padding-bottom: 12px; margin-bottom: 18px; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; } th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
  .r { text-align: right; } .box { border: 1px solid #ccc; padding: 12px; border-radius: 6px; }
  .cols { display: flex; gap: 20px; } .cols > div { flex: 1; }
  @media print { button { display: none; } body { margin: 10mm; } }
</style></head>
<body onload="window.print()">
<button onclick="window.print()" style="float:right">Print</button>
<div class="top">
  <div><h1>{{ $store['name'] }}</h1><div class="muted">{{ $store['phone'] }} · {{ $store['email'] }}</div></div>
  <div class="r"><h1>{{ $order->order_no }}</h1><div class="muted">{{ $order->created_at->format('j M Y') }}</div></div>
</div>
<div class="cols">
  <div class="box"><strong>Deliver to</strong><br>{{ $order->customer_name }}<br>{{ $order->address }}<br>{{ $order->city }}, {{ $order->district }}<br>{{ $order->phone }}</div>
  <div class="box"><strong>Payment</strong><br>{{ $order->payment_method }} ({{ ucfirst($order->payment_status) }})<br>
    @if ($order->payment_method === 'Cash on Delivery' && $order->payment_status !== 'paid')<strong style="font-size:18px">Collect: LKR {{ number_format($order->total) }}</strong>@endif
    @if ($order->notes)<br><br><strong>Notes:</strong> {{ $order->notes }}@endif
  </div>
</div>
<table>
  <tr><th>Item</th><th>Size</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr>
  @foreach ($order->items as $i)<tr><td>{{ $i->name }}</td><td>{{ $i->size }}</td><td class="r">{{ $i->qty }}</td><td class="r">{{ number_format($i->price) }}</td><td class="r">{{ number_format($i->line_total) }}</td></tr>@endforeach
  <tr><td colspan="4" class="r">Subtotal</td><td class="r">{{ number_format($order->subtotal) }}</td></tr>
  @if ($order->discount)<tr><td colspan="4" class="r">Discount ({{ $order->promo_code }})</td><td class="r">− {{ number_format($order->discount) }}</td></tr>@endif
  <tr><td colspan="4" class="r">Delivery</td><td class="r">{{ $order->shipping ? number_format($order->shipping) : 'Free' }}</td></tr>
  <tr><td colspan="4" class="r"><strong>Total (LKR)</strong></td><td class="r"><strong>{{ number_format($order->total) }}</strong></td></tr>
</table>
<p class="muted" style="margin-top:30px">Thank you for shopping with {{ $store['name'] }} — 100% authentic products. Damaged or wrong item? Contact us within 48 hours.</p>
</body></html>
