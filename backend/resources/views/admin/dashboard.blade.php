@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<div class="stats">
  <div class="stat"><span>Orders today</span><strong>{{ $stats['today'] }}</strong></div>
  <div class="stat"><span>Orders this month</span><strong>{{ $stats['month_orders'] }}</strong></div>
  <div class="stat"><span>Sales this month</span><strong>LKR {{ number_format($stats['month_revenue']) }}</strong></div>
  <div class="stat"><span>To process</span><strong>{{ $stats['pending'] }}</strong></div>
  <div class="stat"><span>Subscribers</span><strong>{{ $stats['subscribers'] }}</strong></div>
</div>

<div class="grid g-main">
  <div>
    <div class="card">
      <h2>Sales — last 14 days</h2>
      @php($max = max(1, $chart->max('total')))
      <div class="bars">
        @foreach ($chart as $d)
          <div title="{{ $d['label'] }}: LKR {{ number_format($d['total']) }}"><i style="height:{{ round($d['total'] / $max * 100) }}%"></i>{{ $d['label'] }}</div>
        @endforeach
      </div>
    </div>
    <div class="card">
      <div class="topline" style="margin-bottom:8px"><h2 style="margin:0">Latest orders</h2><a href="{{ route('admin.orders.index') }}">All orders →</a></div>
      <div class="table-wrap"><table class="t">
        <tr><th>Order</th><th>Customer</th><th>Status</th><th class="num">Total</th><th>Placed</th></tr>
        @forelse ($recent as $o)
          <tr>
            <td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a></td>
            <td>{{ $o->customer_name }}<br><span class="muted small">{{ $o->city }}</span></td>
            <td>@include('admin._status', ['status' => $o->status])</td>
            <td class="num">LKR {{ number_format($o->total) }}</td>
            <td class="small muted">{{ $o->created_at->diffForHumans() }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty">No orders yet. They'll appear here as soon as a customer checks out.</td></tr>
        @endforelse
      </table></div>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Low stock</h2>
      @forelse ($lowStock as $p)
        <div class="actions" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line)">
          <a href="{{ route('admin.products.edit', $p) }}">{{ $p->full_name }}</a>
          <span class="badge {{ $p->stock ? 'b-warn' : 's-cancelled' }}">{{ $p->stock ? $p->stock.' left' : 'Sold out' }}</span>
        </div>
      @empty
        <p class="muted">All products have more than 5 in stock.</p>
      @endforelse
    </div>
    <div class="card">
      <h2>Best sellers</h2>
      @forelse ($top as $t)
        <div class="actions" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line)">
          <span>{{ $t->name }}</span><span class="muted small">{{ $t->qty }} sold</span>
        </div>
      @empty
        <p class="muted">No sales yet.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
