<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Changer la colonne photo de VARCHAR à TEXT pour supporter les images base64
        // Utilisation de SQL brut car Laravel nécessite Doctrine DBAL pour change()
        if (Schema::hasColumn('users', 'photo')) {
            DB::statement('ALTER TABLE users MODIFY COLUMN photo TEXT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revenir à VARCHAR(255) si nécessaire
        if (Schema::hasColumn('users', 'photo')) {
            DB::statement('ALTER TABLE users MODIFY COLUMN photo VARCHAR(255) NULL');
        }
    }
};
