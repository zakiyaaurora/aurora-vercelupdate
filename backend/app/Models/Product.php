<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'product_code',
        'name',
        'category_id',
        'description',
        'color',
        'size',
        'material',
        'brand',
        'rental_price',
        'deposit',
        'late_fee_per_day',
        'purchase_price',
        'status',
        'photo_url',
    ];

    protected $casts = [
        'rental_price' => 'float',
        'deposit' => 'float',
        'late_fee_per_day' => 'float',
        'purchase_price' => 'float',
        'status' => 'string',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }
}
