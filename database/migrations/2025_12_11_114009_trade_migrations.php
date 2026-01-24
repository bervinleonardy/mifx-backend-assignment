<?php

use App\Helpers\Rounding;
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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 25);
            $table->integer('balance');
            $table->timestamps();
        });

        Schema::create('symbols', function (Blueprint $table) {
            $table->id();
            $table->string('name', 10);
            $table->integer('contract_size');
            $table->enum('rounding', Rounding::values());
            $table->timestamps();
        });

        Schema::create('chunk_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('symbol_id');
            $table->integer('delay')->comment('in second');
            $table->integer('volume');
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('symbol_id');
            $table->string('symbol', 25);
            $table->decimal('price', 8, 4);
            $table->decimal('lot', 8, 2);
            $table->integer('total_volume');
            $table->enum('order_direction', ['SELL', 'BUY']);
            $table->enum('rounding', Rounding::values());
            $table->timestamps();
        });

        Schema::create('trade_chunks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trade_id');
            $table->integer('delay');
            $table->integer('chunk_volume');
            $table->dateTime('executed_at');
            $table->boolean('is_queued')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
