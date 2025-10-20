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
        Schema::create('daily_price_details', function (Blueprint $table) {
            $table->string('stock_id');
            $table->date('date');

            // Define price columns, nullable for cases with no data
            $table->decimal('open_price', 10, 2)->nullable();
            $table->decimal('close_price', 10, 2)->nullable();
            $table->decimal('high_price', 10, 2)->nullable();
            $table->decimal('low_price', 10, 2)->nullable();
            $table->decimal('price_diff', 10, 2)->nullable();

            // Define volume/amount columns
            $table->unsignedBigInteger('volume');
            $table->unsignedInteger('trade_count');
            $table->unsignedBigInteger('amount');

            // Define composite primary key
            $table->primary(['stock_id', 'date']);

            // Foreign key to stocks table
            $table->foreign('stock_id')->references('id')->on('stocks')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_price_details');
    }
};
