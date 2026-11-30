<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// PROJETS-001 (SGT #394) — réajustements et sprints. Ordre imposé par la clé croisée
// (revue BDD B7) : reajustements sans sprint_id, puis sprints, puis reajustements.sprint_id.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reajustements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->string('reference', 50)->unique(); // RAJ-<CODE>-NNN figé (B6)
            $table->string('type', 20);
            $table->string('titre', 255);
            $table->text('motif');
            $table->text('perimetre')->nullable();
            $table->smallInteger('impact_delai_jours')->nullable();   // signé : un retrait peut avancer la date
            $table->bigInteger('impact_budget_fcfa')->nullable();     // signé, entiers FCFA
            $table->string('statut', 20)->default('propose');
            $table->foreignId('propose_par')->constrained('users')->restrictOnDelete();
            $table->foreignId('decide_par')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('decide_le')->nullable();
            $table->text('motif_decision')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['projet_id', 'numero']);
            $table->index(['statut', 'projet_id']);
        });

        Schema::create('sprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->string('titre', 160);
            $table->text('objectif')->nullable();
            $table->string('origine', 20)->default('conception');
            $table->foreignId('reajustement_id')->nullable()->constrained('reajustements')->nullOnDelete();
            $table->string('statut', 20)->default('planifie');
            $table->date('date_debut_prevue')->nullable();
            $table->date('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();
            // Le score d'évaluation vit dans revues_doyens (sprint_id) : une seule source (revue le-doyen-kt).
            $table->boolean('validation_forcee')->default(false);
            $table->foreignId('valide_par')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('valide_le')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['projet_id', 'numero']);
            $table->index(['projet_id', 'statut']);
        });

        Schema::table('reajustements', function (Blueprint $table) {
            $table->foreignId('sprint_id')->nullable()->after('perimetre')->constrained('sprints')->nullOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE sprints ADD CONSTRAINT chk_sprints_dates CHECK (date_fin_prevue IS NULL OR date_debut_prevue IS NULL OR date_fin_prevue >= date_debut_prevue)');
            DB::statement("ALTER TABLE reajustements ADD CONSTRAINT chk_raj_decision CHECK (statut = 'propose' OR (decide_par IS NOT NULL AND decide_le IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::table('reajustements', function (Blueprint $table) {
            $table->dropForeign(['sprint_id']);
            $table->dropColumn('sprint_id');
        });
        Schema::dropIfExists('sprints');
        Schema::dropIfExists('reajustements');
    }
};
