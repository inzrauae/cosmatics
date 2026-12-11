@extends('admin.layout')
@section('title', 'Order '.$order->order_no)
@section('actions')
  <a class="btn btn-wa" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi '.strtok($order->customer_name, ' ').', this is '.$store['name'].' about your order '.$order->order_no.'.') }}">WhatsApp customer</a>
  <a class="btn btn-o" target="_blank" href="{{ route('admin.orders.print', $order) }}">Print packing slip</a>
  <a class="btn btn-o" href="{{ route('admin.orders.index') }}">← Orders</a>
@endsection
@section('content')
<div class="grid g-main">
  <div>
    <div class="card">
      <div class="actions" style="justify-content:space-between;margin-bottom:10px">
        <div>@include('admin._status', ['status' => $order->status]) <span class="muted small">Placed {{ $order->created_at->format('j M Y, g:i a') }}</span></div>
        <span class="badge {{ $order->payment_status === 'paid' ? 'b-on' : 'b-off' }}">{{ $order->payment_method }} · {{ ucfirst($order->payment_status) }}</span>
      </div>
      <div class="table-wrap"><table class="t">
        <tr><th>Product</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr>
        @foreach ($order->items as $i)
          <tr>
            <td>@if($i->product)<a href="{{ route('admin.products.edit', $i->product) }}">{{ $i->name }}</a>@else{{ $i->name }}@endif <span class="muted small">{{ $i->size }}</span></td>
            <td class="num">{{ number_format($i->price) }}</td><td class="num">{{ $i->qty }}</td><td class="num">{{ number_format($i->line_total) }}</td>
          </tr>
        @endforeach
        <tr><td colspan="3" class="num">Subtotal</td><td class="num">{{ number_format($order->subtotal) }}</td></tr>
        @if ($order->discount)<tr><td colspan="3" class="num">Discount ({{ $order->promo_code }} −{{ $order->promo_percent }}%)</td><td class="num">− {{ number_format($order->discount) }}</td></tr>@endif
        <tr><td colspan="3" class="num">Delivery</td><td class="num">{{ $order->shipping ? number_format($order->shipping) : 'Free' }}</td></tr>
        <tr><td colspan="3" class="num"><strong>Total (LKR)</strong></td><td class="num"><strong>{{ number_format($order->total) }}</strong></td></tr>
      </table></div>
    </div>

    <form class="card" method="POST" action="{{ route('admin.orders.update', $order) }}">
      @csrf @method('PUT')
      <h2>Update order</h2>
      <div class="row">
        <div class="field"><label>Status</label>
          <select name="status">@foreach (config('store.statuses') as $k => $label)<option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label>Payment</label>
          <select name="payment_status">@foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $k => $l)<option value="{{ $k }}" @selected($order->payment_status === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="field"><label>Courier</label><input name="courier" value="{{ old('courier', $order->courier) }}" placeholder="e.g. Domex, Koombiyo"></div>
        <div class="field"><label>Tracking number</label><input name="tracking_no" value="{{ old('tracking_no', $order->tracking_no) }}"></div>
      </div>
      <div class="field"><label>Note for this status change <span class="hint">(shown to the customer on the tracking page)</span></label><input name="status_note" maxlength="500"></div>
      <div class="field"><label>Private admin note</label><textarea name="admin_note">{{ old('admin_note', $order->admin_note) }}</textarea></div>
      <div class="actions" style="justify-content:space-between">
        @if ($order->email)<label class="check"><input type="checkbox" name="notify" value="1" checked> Email the customer if the status changes</label>@else<span class="muted small">No email on this order — update the customer on WhatsApp.</span>@endif
        <button class="btn">Save changes</button>
      </div>
      <p class="hint" style="margin-bottom:0">Cancelling an order puts its items back into stock automatically.</p>
    </form>
  </div>

  <div>
    <div class="card">
      <h2>Customer</h2>
      <dl class="kv">
        <dt>Name</dt><dd>{{ $order->customer_name }}</dd>
        <dt>Phone</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></dd>
        @if ($order->email)<dt>Email</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd>@endif
        <dt>Address</dt><dd>{{ $order->address }}<br>{{ $order->city }}, {{ $order->district }}</dd>
        @if ($order->notes)<dt>Notes</dt><dd style="white-space:pre-line">{{ $order->notes }}</dd>@endif
      </dl>
    </div>
    <div class="card">
      <h2>History</h2>
      <ul class="timeline">
        @foreach ($order->history as $h)
          <li><strong>{{ config('store.statuses')[$h->status] ?? $h->status }}</strong><br><span class="muted small">{{ $h->created_at->format('j M Y, g:i a') }}</span>@if($h->note)<br><span class="small">{{ $h->note }}</span>@endif</li>
        @endforeach
      </ul>
    </div>
    <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Delete order {{ $order->order_no }} permanently? Use 'Cancelled' instead if you want to keep a record.">
      @csrf @method('DELETE')<button class="btn btn-red btn-sm">Delete order</button>
    </form>
  </div>
</div>
@endsection
