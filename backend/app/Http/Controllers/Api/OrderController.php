<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $orders)
    {
        if (filled($request->input('website'))) { // honeypot
            abort(422, 'Invalid submission.');
        }

        $request->merge(['phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('phone'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^(\+?94|0)?7\d{8}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', Rule::in(config('store.districts'))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment' => ['required', Rule::in(config('store.payment_methods'))],
            'promo' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'string', 'max:190'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'phone.regex' => 'Enter a valid Sri Lankan mobile number.',
        ], ['items' => 'bag']);

        $order = $orders->place($data, $request->ip());

        return response()->json(['order' => OrderService::toStorefront($order)], 201);
    }

    /** Order tracking — needs the order number AND the phone number used on the order. */
    public function show(Request $request, string $no)
    {
        $request->validate(['phone' => ['required', 'string', 'max:20']]);

        $order = Order::with(['items', 'history'])->where('order_no', strtoupper(trim($no)))->first();

        if (! $order || $order->phone !== Order::normalisePhone($request->input('phone'))) {
            return response()->json(['message' => 'We couldn\'t find an order with that number and phone.'], 404);
        }

        $labels = config('store.statuses');

        return response()->json(['order' => [
            'no' => $order->order_no,
            'date' => $order->created_at->toIso8601String(),
            'status' => $order->status,
            'statusLabel' => $order->status_label,
            'history' => $order->history->map(fn ($h) => [
                'status' => $h->status,
                'label' => $labels[$h->status] ?? $h->status,
                'at' => $h->created_at->toIso8601String(),
                'note' => $h->note,
            ]),
            'payment' => $order->payment_method,
            'paymentStatus' => $order->payment_status,
            'courier' => $order->courier,
            'trackingNo' => $order->tracking_no,
            'city' => $order->city,
            'district' => $order->district,
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->name, 'size' => (string) $i->size, 'price' => $i->price, 'qty' => $i->qty,
            ]),
            'totals' => [
                'subtotal' => $order->subtotal, 'discount' => $order->discount,
                'shipping' => $order->shipping, 'total' => $order->total,
            ],
        ]]);
    }
}
