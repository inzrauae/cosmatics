<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Subscriber;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $valid = Order::where('status', '!=', 'cancelled');

        $stats = [
            'today' => (clone $valid)->whereDate('created_at', today())->count(),
            'month_orders' => (clone $valid)->where('created_at', '>=', now()->startOfMonth())->count(),
            'month_revenue' => (clone $valid)->where('created_at', '>=', now()->startOfMonth())->sum('total'),
            'pending' => Order::whereIn('status', ['placed', 'confirmed', 'packed'])->count(),
            'subscribers' => Subscriber::count(),
        ];

        $days = collect(range(13, 0))->map(fn ($d) => today()->subDays($d));
        $daily = (clone $valid)->where('created_at', '>=', $days->first())->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());
        $chart = $days->map(fn ($d) => [
            'label' => $d->format('j M'),
            'total' => (int) ($daily->get($d->toDateString())?->sum('total') ?? 0),
        ]);

        $top = OrderItem::selectRaw('name, SUM(qty) as qty, SUM(line_total) as revenue')
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->groupBy('name')->orderByDesc('qty')->limit(5)->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'chart' => $chart,
            'top' => $top,
            'recent' => Order::latest()->limit(8)->get(),
            'lowStock' => Product::active()->where('stock', '<=', 5)->orderBy('stock')->get(),
        ]);
    }
}
