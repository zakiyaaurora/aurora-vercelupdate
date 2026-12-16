<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('customer_code')->nullable()->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('lingkar_dada', 6, 1)->nullable();
            $table->decimal('lingkar_perut', 6, 1)->nullable();
            $table->decimal('lingkar_lengan', 6, 1)->nullable();
            $table->decimal('lingkar_ketiak', 6, 1)->nullable();
            $table->decimal('tinggi_badan', 6, 1)->nullable();
            $table->decimal('berat_badan', 6, 1)->nullable();
            $table->decimal('panjang_badan', 6, 1)->nullable();
            $table->decimal('panjang_lengan', 6, 1)->nullable();
            $table->text('measurement_notes')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
