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
        Schema::create('product_color_images', function (Blueprint $table) {
            $table->id();
            $table->foreignid('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignid('color_id')->constrained('colors')->cascadeOnDelete();
            $table->longText('image'); // تغيير من string لـ longText لتخزين base64
            $table->string('image_type')->default('jpeg'); // لحفظ نوع الصورة (jpeg, png, etc)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_color_images');
    }
};
