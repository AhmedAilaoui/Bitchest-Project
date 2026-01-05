<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeUserIdNullableInClientRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('client_requests', function (Blueprint $table) {
            // Supprimer la contrainte de clé étrangère existante
            $table->dropForeign(['user_id']);
            
            // Supprimer la colonne
            $table->dropColumn('user_id');
        });
        
        Schema::table('client_requests', function (Blueprint $table) {
            // Recréer la colonne comme nullable
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            
            // Recréer la contrainte de clé étrangère
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('client_requests', function (Blueprint $table) {
            // Supprimer la contrainte
            $table->dropForeign(['user_id']);
            
            // Supprimer la colonne
            $table->dropColumn('user_id');
        });
        
        Schema::table('client_requests', function (Blueprint $table) {
            // Recréer la colonne comme non nullable
            $table->unsignedBigInteger('user_id')->nullable(false)->after('id');
            
            // Recréer la contrainte
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }
}
