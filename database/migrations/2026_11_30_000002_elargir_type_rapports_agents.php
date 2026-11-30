<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// RAPPORT-PROJETS-001 : l'enum rapports_agents.type devient un varchar contrôlé
// par l'application (ajout du type « synthese » pour le rapport d'évolution du soir).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapports_agents', function (Blueprint $table) {
            $table->string('type', 20)->change();
        });
    }

    public function down(): void
    {
        // Toute valeur hors de l'ancienne liste (dont « synthese ») est requalifiée avant le retour à l'enum.
        DB::table('rapports_agents')
            ->whereNotIn('type', ['session', 'sprint', 'bug', 'deploiement', 'audit', 'quotidien'])
            ->update(['type' => 'quotidien']);
        Schema::table('rapports_agents', function (Blueprint $table) {
            $table->enum('type', ['session', 'sprint', 'bug', 'deploiement', 'audit', 'quotidien'])->change();
        });
    }
};
