<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_prices', function (Blueprint $table) {
            $table->id();
            $table->string('coin_id', 64);
            $table->string('symbol', 16);
            $table->string('name', 128);
            $table->decimal('current_price', 20, 8);
            $table->decimal('market_cap', 30, 2)->nullable();
            $table->decimal('total_volume', 30, 2)->nullable();
            $table->decimal('price_change_percentage_24h', 10, 4)->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();

            $table->index(['coin_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_prices');
    }
};
