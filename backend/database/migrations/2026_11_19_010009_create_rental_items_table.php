<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('rental_id');
            $table->uuid('inventory_item_id')->nullable();
            $table->uuid('product_id');
            $table->decimal('rental_price', 14, 2)->default(0);
            $table->string('condition_out')->default('GOOD');
            $table->string('condition_return')->nullable();
            $table->decimal('damage_fee', 14, 2)->default(0);
            $table->decimal('lost_fee', 14, 2)->default(0);
            $table->text('notes')->nullable();

            $table->foreign('rental_id')->references('id')->on('rentals')->cascadeOnDelete();
            $table->foreign('inventory_item_id')->references('id')->on('inventory_items')->nullOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->index('rental_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_items');
    }
};
