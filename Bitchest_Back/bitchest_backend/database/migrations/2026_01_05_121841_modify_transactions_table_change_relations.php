<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyTransactionsTableChangeRelations extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Vérifier si les anciennes colonnes existent
            if (Schema::hasColumn('transactions', 'wallet_id') && Schema::hasColumn('transactions', 'cryptocurrency_id')) {
                // Supprimer les anciennes clés étrangères et colonnes
                $table->dropForeign(['wallet_id']);
                $table->dropForeign(['cryptocurrency_id']);
                $table->dropColumn(['wallet_id', 'cryptocurrency_id']);
            }

            // Ajouter la nouvelle colonne crypto_wallet_id si elle n'existe pas déjà
            if (!Schema::hasColumn('transactions', 'crypto_wallet_id')) {
                $table->foreignId('crypto_wallet_id')
                    ->after('id')
                    ->constrained('crypto_wallets')
                    ->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Supprimer la nouvelle colonne
            $table->dropForeign(['crypto_wallet_id']);
            $table->dropColumn('crypto_wallet_id');

            // Restaurer les anciennes colonnes
            $table->foreignId('wallet_id')
                ->after('id')
                ->constrained()
                ->onDelete('cascade');

            $table->foreignId('cryptocurrency_id')
                ->after('wallet_id')
                ->constrained('cryptocurrencies')
                ->onDelete('cascade');
        });
    }
}
