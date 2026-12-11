@extends('admin.layout')
@section('title', 'Orders')
@section('actions')
  <a class="btn btn-o" href="{{ route('admin.orders.export', request()->query()) }}">Export CSV</a>
@endsection
@section('content')
<div class="actions" style="margin-bottom:14px">
  <a class="badge {{ request('status') ? '' : 'b-on' }}" href="{{ route('admin.orders.index') }}">All ({{ $counts->sum() }})</a>
  @foreach (config('store.statuses') as $k => $label)
    <a class="badge {{ request('status') === $k ? 's-'.$k : '' }}" href="{{ route('admin.orders.index', ['status' => $k]) }}">{{ $label }} ({{ $counts[$k] ?? 0 }})</a>
  @endforeach
</div>
<form class="filters" method="GET">
  @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
  <div><label>Search</label><input type="search" name="q" value="{{ request('q') }}" placeholder="Order no, name or phone"></div>
  <div><label>From</label><input type="date" name="from" value="{{ request('from') }}"></div>
  <div><label>To</label><input type="date" name="to" value="{{ request('to') }}"></div>
  <button class="btn">Filter</button>
  @if(request()->hasAny(['q','from','to']))<a class="btn btn-o" href="{{ route('admin.orders.index', request()->only('status')) }}">Clear</a>@endif
</form>
<div class="card" style="padding:8px 12px">
  <div class="table-wrap"><table class="t">
    <tr><th>Order</th><th>Date</th><th>Customer</th><th>Deliver to</th><th>Payment</th><th>Status</th><th class="num">Total</th></tr>
    @forelse ($orders as $o)
      <tr>
        <td><a href="{{ route('admin.orders.show', $o) }}"><strong>{{ $o->order_no }}</strong></a><br><span class="muted small">{{ $o->items_count }} line(s)</span></td>
        <td class="small">{{ $o->created_at->format('j M Y') }}<br><span class="muted">{{ $o->created_at->format('g:i a') }}</span></td>
        <td>{{ $o->customer_name }}<br><span class="muted small">{{ $o->phone }}</span></td>
        <td>{{ $o->city }}<br><span class="muted small">{{ $o->district }}</span></td>
        <td class="small">{{ $o->payment_method }}<br><span class="badge {{ $o->payment_status === 'paid' ? 'b-on' : 'b-off' }}">{{ ucfirst($o->payment_status) }}</span></td>
        <td>@include('admin._status', ['status' => $o->status])</td>
        <td class="num"><strong>LKR {{ number_format($o->total) }}</strong></td>
      </tr>
    @empty
      <tr><td colspan="7" class="empty">No orders found.</td></tr>
    @endforelse
  </table></div>
  {{ $orders->links() }}
</div>
@endsection
