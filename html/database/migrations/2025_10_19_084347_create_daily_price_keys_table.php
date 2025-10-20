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
        Schema::create('daily_price_keys', function (Blueprint $table) {
            $table->string('stock_id');
            $table->date('date');

            $table->foreign('stock_id')->references('id')->on('stocks')->onDelete('cascade');
            $table->primary(['stock_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_price_keys');
    }
};
