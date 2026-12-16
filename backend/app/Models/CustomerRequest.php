<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerRequest extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'phone',
        'whatsapp',
        'email',
        'address',
        'city',
        'province',
        'postal_code',
        'product_id',
        'rental_start_date',
        'rental_end_date',
        'event_date',
        'fulfillment_method',
        'fitting_method',
        'fitting_date',
        'fitting_time',
        'notes',
        'terms_accepted',
        'status',
        'rejection_reason',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'rental_start_date' => 'date:Y-m-d',
        'rental_end_date' => 'date:Y-m-d',
        'event_date' => 'date:Y-m-d',
        'fitting_date' => 'date:Y-m-d',
        'processed_at' => 'datetime',
        'terms_accepted' => 'boolean',
        'status' => 'string',
        'fulfillment_method' => 'string',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
