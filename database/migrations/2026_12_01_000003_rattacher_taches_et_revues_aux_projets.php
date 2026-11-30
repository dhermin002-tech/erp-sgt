<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// PROJETS-001 (SGT #394) — clés étrangères projet / sprint / réajustement sur les tâches,
// sprint sur les revues (Q2 : les évaluations d'un sprint sont des revues), journal des
// décisions (B14), version de synchronisation mobile par utilisateur (curseur exact).
// Colonnes NULL : la reprise remplit projet_id, le NOT NULL vient dans une migration séparée.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            $table->foreignId('projet_id')->nullable()->after('projet')->constrained('projets')->restrictOnDelete();
            $table->foreignId('sprint_id')->nullable()->after('projet_id')->constrained('sprints')->nullOnDelete();
            $table->foreignId('reajustement_id')->nullable()->after('sprint_id')->constrained('reajustements')->nullOnDelete();
            $table->index(['projet_id', 'statut', 'archived_at']);
            $table->index(['sprint_id', 'statut']);
        });

        Schema::table('revues_doyens', function (Blueprint $table) {
            $table->foreignId('sprint_id')->nullable()->after('tache_id')->constrained('sprints')->nullOnDelete();
            $table->index(['sprint_id', 'revue_le']);
        });

        Schema::table('tache_user', function (Blueprint $table) {
            $table->index(['user_id', 'tache_id']);
        });

        Schema::create('projets_evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->string('objet_type', 20);          // projet, sprint, reajustement, tache
            $table->unsignedBigInteger('objet_id');
            $table->string('action', 40);
            $table->foreignId('auteur_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('motif')->nullable();
            $table->json('avant')->nullable();
            $table->json('apres')->nullable();
            $table->string('canal', 20)->nullable();   // web, mobile, mcp, migration (E7)
            $table->unsignedBigInteger('jeton_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['projet_id', 'created_at']);
            $table->index(['objet_type', 'objet_id']);
        });

        Schema::create('synchro_versions', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('synchro_versions');
        Schema::dropIfExists('projets_evenements');
        Schema::table('tache_user', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'tache_id']);
        });
        Schema::table('revues_doyens', function (Blueprint $table) {
            $table->dropForeign(['sprint_id']);
            $table->dropIndex(['sprint_id', 'revue_le']);
            $table->dropColumn('sprint_id');
        });
        Schema::table('taches', function (Blueprint $table) {
            $table->dropForeign(['projet_id']);
            $table->dropForeign(['sprint_id']);
            $table->dropForeign(['reajustement_id']);
            $table->dropIndex(['projet_id', 'statut', 'archived_at']);
            $table->dropIndex(['sprint_id', 'statut']);
            $table->dropColumn(['projet_id', 'sprint_id', 'reajustement_id']);
        });
    }
};
