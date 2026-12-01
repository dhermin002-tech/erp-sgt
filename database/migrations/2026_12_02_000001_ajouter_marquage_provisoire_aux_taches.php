<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// SEC-R10-001 (SGT #400) — tâche « provisoire » (cas B) : seule une décision humaine du manager
// (web, PWA ou application mobile) peut la clôturer, l'archiver, la supprimer ou lever le marquage.
// Colonnes ajoutées sans valeur reprise : toutes les tâches existantes restent non provisoires.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->boolean('est_provisoire')->default(false)->after('statut');
            $table->timestamp('provisoire_leve_le')->nullable()->after('est_provisoire');
            $table->foreignId('provisoire_leve_par')->nullable()->after('provisoire_leve_le')
                ->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->index(['est_provisoire', 'statut'], 'taches_provisoire_statut_index');
        });
    }

    public function down(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->dropIndex('taches_provisoire_statut_index');
            $table->dropConstrainedForeignId('provisoire_leve_par');
            $table->dropColumn(['est_provisoire', 'provisoire_leve_le']);
        });
    }
};
