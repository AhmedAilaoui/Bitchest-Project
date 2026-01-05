<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cryptocurrencies', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('symbol')->unique();
            $table->string('image')->nullable();

            $table->decimal('current_price', 18, 8);
            $table->decimal('change24h', 10, 2)->nullable();
            $table->decimal('market_cap', 20, 2)->nullable();

            $table->boolean('in_stock')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cryptocurrencies');
    }
};