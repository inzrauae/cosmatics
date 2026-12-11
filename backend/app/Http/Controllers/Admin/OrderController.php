<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusUpdated;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private function filtered(Request $request)
    {
        return Order::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, function ($q, $term) {
                $q->where(fn ($q) => $q->where('order_no', 'like', "%$term%")
                    ->orWhere('customer_name', 'like', "%$term%")
                    ->orWhere('phone', 'like', '%' . preg_replace('/\D/', '', $term) . '%'));
            })
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest();
    }

    public function index(Request $request)
    {
        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->withCount('items')->paginate(25)->withQueryString(),
            'counts' => Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function export(Request $request)
    {
        $orders = $this->filtered($request)->with('items')->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Date', 'Status', 'Name', 'Phone', 'Email', 'Address', 'City', 'District',
                'Payment', 'Payment status', 'Items', 'Subtotal', 'Discount', 'Delivery', 'Total', 'Courier', 'Tracking']);
            foreach ($orders as $o) {
                fputcsv($out, [$o->order_no, $o->created_at->format('Y-m-d H:i'), $o->status_label, $o->customer_name,
                    $o->phone, $o->email, $o->address, $o->city, $o->district, $o->payment_method, $o->payment_status,
                    $o->items->map(fn ($i) => "{$i->name} x{$i->qty}")->implode('; '),
                    $o->subtotal, $o->discount, $o->shipping, $o->total, $o->courier, $o->tracking_no]);
            }
            fclose($out);
        }, 'orders-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function show(Order $order)
    {
        $order->load('items.product', 'history');
        $wa = preg_replace('/^0/', '94', $order->phone);

        return view('admin.orders.show', compact('order', 'wa'));
    }

    public function print(Order $order)
    {
        $order->load('items');

        return view('admin.orders.print', compact('order'));
    }

    public function update(Request $request, Order $order, OrderService $service)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('store.statuses')))],
            'payment_status' => ['required', Rule::in(['unpaid', 'paid', 'refunded'])],
            'courier' => ['nullable', 'string', 'max:80'],
            'tracking_no' => ['nullable', 'string', 'max:80'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'status_note' => ['nullable', 'string', 'max:500'],
        ]);

        $from = $order->status;
        $changed = $from !== $data['status'];

        DB::transaction(function () use ($order, $data, $from, $changed, $service) {
            $order->fill(collect($data)->except('status', 'status_note')->all())->save();
            if ($changed) {
                $service->adjustStockForStatusChange($order, $from, $data['status']);
                $order->setStatus($data['status'], $data['status_note'] ?? null);
            }
        });

        if ($changed && $order->email && $request->boolean('notify')) {
            try {
                Mail::to($order->email)->send(new OrderStatusUpdated($order));
            } catch (\Throwable $e) {
                report($e);

                return back()->with('ok', 'Order updated, but the email could not be sent — check mail settings in .env.');
            }
        }

        return back()->with('ok', 'Order updated.');
    }

    public function destroy(Order $order, OrderService $service)
    {
        DB::transaction(function () use ($order, $service) {
            $order->load('items.product');
            // Items not yet sent out go back into stock; shipped/delivered/cancelled ones don't.
            if (in_array($order->status, ['placed', 'confirmed', 'packed'], true)) {
                $service->adjustStockForStatusChange($order, $order->status, 'cancelled');
            }
            $order->delete();
        });

        return redirect()->route('admin.orders.index')->with('ok', "Order {$order->order_no} deleted.");
    }
}
