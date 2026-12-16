<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalItem extends Model
{
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'rental_id',
        'inventory_item_id',
        'product_id',
        'rental_price',
        'condition_out',
        'condition_return',
        'damage_fee',
        'lost_fee',
        'notes',
    ];

    protected $casts = [
        'rental_price' => 'float',
        'damage_fee' => 'float',
        'lost_fee' => 'float',
        'condition_out' => 'string',
        'condition_return' => 'string',
    ];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
