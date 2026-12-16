<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'rental_number',
        'booking_id',
        'customer_id',
        'pickup_date',
        'due_date',
        'actual_return_date',
        'status',
        'subtotal',
        'deposit',
        'total',
        'late_fee',
        'damage_fee',
        'lost_fee',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'pickup_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'actual_return_date' => 'date:Y-m-d',
        'subtotal' => 'float',
        'deposit' => 'float',
        'total' => 'float',
        'late_fee' => 'float',
        'damage_fee' => 'float',
        'lost_fee' => 'float',
        'status' => 'string',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<RentalItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }
}
