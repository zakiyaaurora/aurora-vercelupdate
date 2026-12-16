<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('rental_number')->nullable()->unique();
            $table->uuid('booking_id')->nullable();
            $table->uuid('customer_id');
            $table->date('pickup_date')->nullable();
            $table->date('due_date');
            $table->date('actual_return_date')->nullable();
            $table->string('status')->default('OUT');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('deposit', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('late_fee', 14, 2)->default(0);
            $table->decimal('damage_fee', 14, 2)->default(0);
            $table->decimal('lost_fee', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index('customer_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
