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
        Schema::table('orders', function (Blueprint $table) {
            // تغيير العمود من enum لـ string مع الافتراضي 'processing'
            $table->string('return_status', 200)->default('processing')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // نرجع للـ string العادي بدون enum
            $table->string('return_status', 200)->default('processing')->change();
        });
    }
};
