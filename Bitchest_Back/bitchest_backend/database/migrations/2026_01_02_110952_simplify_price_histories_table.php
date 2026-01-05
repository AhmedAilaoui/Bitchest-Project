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
        // Supprimer les contraintes uniques si elles existent
        // Récupérer tous les index uniques de la table
        $indexes = DB::select("SHOW INDEX FROM price_histories WHERE Non_unique = 0");
        
        foreach ($indexes as $index) {
            // Supprimer les index qui contiennent cryptocurrency_id et date
            if (strpos($index->Key_name, 'cryptocurrency_id') !== false && 
                strpos($index->Key_name, 'date') !== false) {
                try {
                    DB::statement("ALTER TABLE price_histories DROP INDEX {$index->Key_name}");
                } catch (\Exception $e) {
                    // Ignorer les erreurs
                }
            }
        }

        // Supprimer les colonnes inutiles si elles existent
        Schema::table('price_histories', function (Blueprint $table) {
            $columnsToDrop = ['open', 'close', 'high', 'low', 'volume', 'market_cap', 'source', 'interval', 'created_at', 'updated_at'];
            
            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('price_histories', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        // Si la colonne 'close' existe et 'price' n'existe pas, renommer 'close' en 'price'
        if (Schema::hasColumn('price_histories', 'close') && !Schema::hasColumn('price_histories', 'price')) {
            DB::statement('ALTER TABLE price_histories CHANGE close price DECIMAL(18,8) NOT NULL');
        }

        // S'assurer que la colonne price existe
        if (!Schema::hasColumn('price_histories', 'price')) {
            Schema::table('price_histories', function (Blueprint $table) {
                $table->decimal('price', 18, 8)->after('date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restaurer les colonnes supprimées (pour rollback)
        Schema::table('price_histories', function (Blueprint $table) {
            // Renommer price en close si nécessaire
            if (Schema::hasColumn('price_histories', 'price') && !Schema::hasColumn('price_histories', 'close')) {
                DB::statement('ALTER TABLE price_histories CHANGE price close DECIMAL(18,8) NOT NULL');
            }
            
            // Ajouter les colonnes OHLCV
            if (!Schema::hasColumn('price_histories', 'open')) {
                $table->decimal('open', 18, 8)->nullable()->after('date');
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
            if (!Schema::hasColumn('price_histories', 'created_at')) {
                $table->timestamps();
            }
            
            // Restaurer la contrainte unique
            try {
                $table->unique(['cryptocurrency_id', 'date', 'interval']);
            } catch (\Exception $e) {
                // Ignorer si la contrainte existe déjà
            }
        });
    }
};
