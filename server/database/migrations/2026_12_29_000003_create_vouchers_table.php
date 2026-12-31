<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->string('name')->nullable();
            $table->unsignedInteger('amount');
            $table->timestamps();
            $table->softDeletes();
        });

        // How many products of a transaction are paid by a voucher
        Schema::create('transaction_voucher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained();
            $table->foreignId('voucher_id')->constrained();
            $table->unsignedInteger('amount');
            $table->timestamps();

            $table->unique(['transaction_id', 'voucher_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_voucher');
        Schema::dropIfExists('vouchers');
    }
};
