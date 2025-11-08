<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            // بدل enum خليها string مع طول مناسب
            $table->string('method', 200); // vodafone_cash أو instapay
            $table->longText('receipt_image'); // نص طويل للصورة
            $table->string('receipt_image_type', 10)->default('jpeg'); // نوع الصورة

            $table->string('status', 200)->default('processing'); // processing, completed, failed
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
