<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// DESIGN-3011 (SGT #391) : l'ancien violet des comptes agents IA est remplacé par la sarcelle du système.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereIn('agent_couleur', ['#7C3FBF', '#7c3fbf'])->update(['agent_couleur' => '#0E7490']);
    }

    public function down(): void
    {
        // Changement de couleur purement visuel : aucun retour nécessaire.
    }
};
