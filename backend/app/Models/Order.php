<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_no', 'customer_name', 'phone', 'email', 'address', 'city', 'district', 'notes',
        'payment_method', 'payment_status', 'status', 'subtotal', 'discount', 'promo_code', 'promo_percent',
        'shipping', 'total', 'courier', 'tracking_no', 'admin_note', 'ip',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return config('store.statuses')[$this->status] ?? ucfirst($this->status);
    }

    public static function generateNumber(): string
    {
        do {
            $no = 'AG' . random_int(100000, 999999);
        } while (static::where('order_no', $no)->exists());

        return $no;
    }

    /** Normalise a Sri Lankan mobile number to 07XXXXXXXX. */
    public static function normalisePhone(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (str_starts_with($d, '94')) $d = substr($d, 2);
        if (! str_starts_with($d, '0')) $d = '0' . $d;

        return $d;
    }

    public function setStatus(string $status, ?string $note = null): void
    {
        $this->status = $status;
        $this->save();
        $this->history()->create(['status' => $status, 'note' => $note]);
    }
}
