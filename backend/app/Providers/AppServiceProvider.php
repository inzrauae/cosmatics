<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Separate counters per endpoint (keyed by route pattern + IP).
        $by = fn (Request $r, string $name) => $name . '|' . ($r->route()?->uri() ?? $r->path()) . '|' . $r->ip();
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($by($r, 'api')));
        RateLimiter::for('orders', fn (Request $r) => Limit::perMinute(10)->by($by($r, 'orders')));
        RateLimiter::for('tracking', fn (Request $r) => Limit::perMinute(20)->by($by($r, 'tracking')));
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(5)->by($by($r, 'forms')));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(6)->by('login|' . $r->ip()));

        View::composer(['emails.*', 'admin.*'], fn ($view) => $view->with('store', Setting::store()));

        View::composer('admin.layout', fn ($view) => $view->with('badges', [
            'orders' => Order::where('status', 'placed')->count(),
            'reviews' => Review::where('is_approved', false)->count(),
            'messages' => ContactMessage::where('is_read', false)->count(),
        ]));
    }
}
