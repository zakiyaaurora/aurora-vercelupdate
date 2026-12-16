<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'customer_code',
        'name',
        'phone',
        'whatsapp',
        'email',
        'address',
        'birth_date',
        'gender',
        'notes',
        'lingkar_dada',
        'lingkar_perut',
        'lingkar_lengan',
        'lingkar_ketiak',
        'tinggi_badan',
        'berat_badan',
        'panjang_badan',
        'panjang_lengan',
        'measurement_notes',
    ];

    protected $casts = [
        'birth_date' => 'date:Y-m-d',
        'lingkar_dada' => 'float',
        'lingkar_perut' => 'float',
        'lingkar_lengan' => 'float',
        'lingkar_ketiak' => 'float',
        'tinggi_badan' => 'float',
        'berat_badan' => 'float',
        'panjang_badan' => 'float',
        'panjang_lengan' => 'float',
    ];

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Rental, $this>
     */
    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
