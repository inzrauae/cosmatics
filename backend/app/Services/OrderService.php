<?php

namespace App\Services;

use App\Mail\NewOrderAdmin;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Price and place an order. Prices, stock, promo and delivery are always
     * worked out here from the database — never trusted from the browser.
     *
     * @param  array  $data  validated checkout data
     */
    public function place(array $data, ?string $ip = null): Order
    {
        $order = DB::transaction(function () use ($data, $ip) {
            // Merge duplicate lines
            $wanted = [];
            foreach ($data['items'] as $line) {
                $wanted[$line['id']] = ($wanted[$line['id']] ?? 0) + (int) $line['qty'];
            }

            $products = Product::active()->whereIn('slug', array_keys($wanted))->lockForUpdate()->get()->keyBy('slug');

            $problems = [];
            foreach ($wanted as $slug => $qty) {
                $p = $products->get($slug);
                if (! $p) {
                    $problems[] = 'One of the products in your bag is no longer available.';
                } elseif ($p->stock < $qty) {
                    $problems[] = $p->stock > 0
                        ? "Only {$p->stock} of {$p->full_name} left — please reduce the quantity."
                        : "{$p->full_name} has just sold out.";
                }
            }
            if ($problems) {
                throw ValidationException::withMessages(['items' => $problems]);
            }

            $subtotal = 0;
            foreach ($wanted as $slug => $qty) {
                $subtotal += $products[$slug]->price * $qty;
            }

            $promo = PromoCode::findUsable($data['promo'] ?? null);
            $pct = $promo?->percent ?? 0;
            $discount = (int) round($subtotal * $pct / 100);
            $shipping = $subtotal - $discount >= (int) Setting::get('freeShippingOver') ? 0 : (int) Setting::get('shippingFee');

            $order = Order::create([
                'order_no' => Order::generateNumber(),
                'customer_name' => $data['name'],
                'phone' => Order::normalisePhone($data['phone']),
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'city' => $data['city'],
                'district' => $data['district'],
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment'],
                'status' => 'placed',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'promo_code' => $promo?->code,
                'promo_percent' => $pct,
                'shipping' => $shipping,
                'total' => $subtotal - $discount + $shipping,
                'ip' => $ip,
            ]);

            foreach ($wanted as $slug => $qty) {
                $p = $products[$slug];
                $order->items()->create([
                    'product_id' => $p->id,
                    'product_slug' => $p->slug,
                    'name' => $p->full_name,
                    'size' => $p->size,
                    'price' => $p->price,
                    'qty' => $qty,
                    'line_total' => $p->price * $qty,
                ]);
                $p->decrement('stock', $qty);
            }

            $promo?->increment('used_count');
            $order->history()->create(['status' => 'placed']);

            return $order;
        });

        $order->load('items');
        $this->notify($order);

        return $order;
    }

    /** Put stock back when an order is cancelled (and take it again if un-cancelled). */
    public function adjustStockForStatusChange(Order $order, string $from, string $to): void
    {
        if ($from !== 'cancelled' && $to === 'cancelled') {
            foreach ($order->items as $item) {
                $item->product?->increment('stock', $item->qty);
            }
        } elseif ($from === 'cancelled' && $to !== 'cancelled') {
            foreach ($order->items as $item) {
                $item->product?->decrement('stock', $item->qty);
            }
        }
    }

    private function notify(Order $order): void
    {
        try {
            if ($to = Setting::notifyEmail()) {
                Mail::to($to)->send(new NewOrderAdmin($order));
            }
            if ($order->email) {
                Mail::to($order->email)->send(new OrderConfirmation($order));
            }
        } catch (\Throwable $e) {
            report($e); // never fail an order because email isn't set up
        }
    }

    /** Same shape the storefront used for orders saved in localStorage. */
    public static function toStorefront(Order $order): array
    {
        return [
            'no' => $order->order_no,
            'date' => $order->created_at->toIso8601String(),
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->phone,
                'email' => (string) $order->email,
                'address' => $order->address,
                'city' => $order->city,
                'district' => $order->district,
                'notes' => (string) $order->notes,
            ],
            'payment' => $order->payment_method,
            'items' => $order->items->map(fn ($i) => [
                'id' => $i->product_slug, 'name' => $i->name, 'size' => (string) $i->size,
                'price' => $i->price, 'qty' => $i->qty,
            ])->values(),
            'totals' => [
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'promo' => $order->promo_code,
                'pct' => $order->promo_percent,
                'shipping' => $order->shipping,
                'total' => $order->total,
            ],
        ];
    }
}
