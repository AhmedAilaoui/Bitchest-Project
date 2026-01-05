<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('wallet_id')
                ->constrained()
                ->onDelete('cascade');

            $table->foreignId('cryptocurrency_id')
                ->constrained('cryptocurrencies')
                ->onDelete('cascade');

            $table->enum('type', ['BUY', 'SELL']);
            $table->decimal('quantity', 20, 10);
            $table->decimal('price', 18, 8);

            $table->timestamp('date')->useCurrent();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};