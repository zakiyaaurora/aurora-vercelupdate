<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('phone');
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code')->nullable();
            $table->uuid('product_id')->nullable();
            $table->date('rental_start_date');
            $table->date('rental_end_date');
            $table->date('event_date')->nullable();
            $table->string('fulfillment_method')->default('PICKUP');
            $table->string('fitting_method')->nullable();
            $table->date('fitting_date')->nullable();
            $table->string('fitting_time')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('terms_accepted')->default(false);
            $table->string('status')->default('PENDING');
            $table->text('rejection_reason')->nullable();
            $table->uuid('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->foreign('processed_by')->references('id')->on('users')->nullOnDelete();
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_requests');
    }
};
