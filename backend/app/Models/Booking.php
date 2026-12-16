<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'booking_number',
        'customer_id',
        'booking_date',
        'event_date',
        'start_date',
        'end_date',
        'status',
        'subtotal',
        'discount',
        'deposit',
        'total',
        'notes',
        'created_by',
        'pickup_method',
        'shipping_recipient',
        'shipping_phone',
        'shipping_address',
        'shipping_date',
        'return_ship_date',
        'return_arrival_date',
        'shipping_notes',
        'shipping_courier',
        'shipping_tracking_number',
    ];

    protected $casts = [
        'booking_date' => 'date:Y-m-d',
        'event_date' => 'date:Y-m-d',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'shipping_date' => 'date:Y-m-d',
        'return_ship_date' => 'date:Y-m-d',
        'return_arrival_date' => 'date:Y-m-d',
        'subtotal' => 'float',
        'discount' => 'float',
        'deposit' => 'float',
        'total' => 'float',
        'status' => 'string',
        'pickup_method' => 'string',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<BookingItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function rental(): HasOne
    {
        return $this->hasOne(Rental::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
