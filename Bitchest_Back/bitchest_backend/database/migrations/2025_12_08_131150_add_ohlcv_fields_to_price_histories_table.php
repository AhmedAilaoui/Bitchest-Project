<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Vérifier si la table existe
        if (!Schema::hasTable('price_histories')) {
            // Créer la table complète si elle n'existe pas
            Schema::create('price_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cryptocurrency_id')
                    ->constrained('cryptocurrencies')
                    ->onDelete('cascade');
                $table->date('date')->index();
                $table->decimal('open', 18, 8)->nullable();
                $table->decimal('close', 18, 8)->nullable();
                $table->decimal('high', 18, 8)->nullable();
                $table->decimal('low', 18, 8)->nullable();
                $table->decimal('volume', 20, 8)->default(0);
                $table->decimal('market_cap', 20, 2)->nullable();
                $table->string('source', 50)->default('internal');
                $table->string('interval', 10)->default('daily');
                $table->timestamps();
                
                $table->unique(['cryptocurrency_id', 'date', 'interval']);
            });
        } else {
            // Ajouter les colonnes manquantes si la table existe déjà
            Schema::table('price_histories', function (Blueprint $table) {
                // Renommer price en close si la colonne price existe
                if (Schema::hasColumn('price_histories', 'price') && !Schema::hasColumn('price_histories', 'close')) {
                    DB::statement('ALTER TABLE price_histories CHANGE price close DECIMAL(18,8) NULL');
                }
                
                // Ajouter les champs OHLCV manquants
                if (!Schema::hasColumn('price_histories', 'open')) {
                    $table->decimal('open', 18, 8)->nullable()->after('date');
                }
                if (!Schema::hasColumn('price_histories', 'close')) {
                    $table->decimal('close', 18, 8)->nullable()->after('open');
                }
                if (!Schema::hasColumn('price_histories', 'high')) {
                    $table->decimal('high', 18, 8)->nullable()->after('close');
                }
                if (!Schema::hasColumn('price_histories', 'low')) {
                    $table->decimal('low', 18, 8)->nullable()->after('high');
                }
                if (!Schema::hasColumn('price_histories', 'volume')) {
                    $table->decimal('volume', 20, 8)->default(0)->after('low');
                }
                if (!Schema::hasColumn('price_histories', 'market_cap')) {
                    $table->decimal('market_cap', 20, 2)->nullable()->after('volume');
                }
                if (!Schema::hasColumn('price_histories', 'source')) {
                    $table->string('source', 50)->default('internal')->after('market_cap');
                }
                if (!Schema::hasColumn('price_histories', 'interval')) {
                    $table->string('interval', 10)->default('daily')->after('source');
                }
                
                // Ajouter index sur date si pas déjà présent (vérification simple)
                try {
                    $table->index('date');
                } catch (\Exception $e) {
                    // Index existe déjà, ignorer l'erreur
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('price_histories', function (Blueprint $table) {
            $columns = ['open', 'high', 'low', 'volume', 'market_cap', 'source', 'interval'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('price_histories', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
