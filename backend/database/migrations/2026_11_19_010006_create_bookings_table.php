<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('booking_number')->nullable()->unique();
            $table->uuid('customer_id');
            $table->date('booking_date')->nullable();
            $table->date('event_date')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('CONFIRMED');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('deposit', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index('customer_id');
            $table->index(['start_date', 'end_date']);

            $table->string('pickup_method')->default('STORE_PICKUP');
            $table->string('shipping_recipient')->nullable();
            $table->string('shipping_phone')->nullable();
            $table->text('shipping_address')->nullable();
            $table->date('shipping_date')->nullable();
            $table->date('return_ship_date')->nullable();
            $table->date('return_arrival_date')->nullable();
            $table->text('shipping_notes')->nullable();
            $table->string('shipping_courier')->nullable();
            $table->string('shipping_tracking_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
