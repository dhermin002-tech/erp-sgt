<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// RAPPORT-PROJETS-001 (SGT #390) — référentiel des projets, revues des doyens,
// points d'attention, notes et instantanés quotidiens d'avancement.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('libelle', 120);
            $table->json('alias')->nullable();
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('revues_doyens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->foreignId('tache_id')->nullable()->constrained('taches')->nullOnDelete();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('doyen_code', 60);
            $table->string('domaine', 40);
            $table->string('verdict', 30);
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('points_valides')->nullable();
            $table->text('risques')->nullable();
            $table->text('corrections')->nullable();
            $table->mediumText('contenu')->nullable();
            $table->string('decision_manager', 30)->nullable();
            $table->dateTime('decision_le')->nullable();
            $table->string('source', 255)->nullable();
            $table->char('empreinte', 64)->nullable()->unique();
            $table->dateTime('revue_le');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['projet_id', 'revue_le']);
        });

        Schema::create('points_attention', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->foreignId('tache_id')->nullable()->constrained('taches')->nullOnDelete();
            $table->foreignId('revue_id')->nullable()->constrained('revues_doyens')->nullOnDelete();
            $table->char('gravite', 2);
            $table->string('libelle', 255);
            $table->text('detail')->nullable();
            $table->string('origine', 20);
            $table->foreignId('signale_par')->nullable()->constrained('users')->nullOnDelete();
            $table->string('statut', 10)->default('ouvert');
            $table->dateTime('leve_le')->nullable();
            $table->foreignId('leve_par')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motif_levee')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['projet_id', 'statut', 'gravite']);
        });

        Schema::create('notes_projet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->foreignId('tache_id')->nullable()->constrained('taches')->nullOnDelete();
            $table->foreignId('auteur_id')->constrained('users')->restrictOnDelete();
            $table->text('contenu');
            $table->boolean('epinglee')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['projet_id', 'epinglee', 'created_at']);
        });

        Schema::create('projets_instantanes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->date('jour');
            $table->unsignedTinyInteger('avancement');
            $table->unsignedSmallInteger('nb_taches');
            $table->unsignedSmallInteger('nb_terminees');
            $table->unsignedSmallInteger('nb_en_retard');
            $table->unsignedSmallInteger('nb_points_ouverts');
            $table->unsignedSmallInteger('nb_p0');
            $table->dateTime('calcule_le');
            $table->unique(['projet_id', 'jour']);
        });

        // Projet technique pour les tâches sans projet (revues et instantanés y sont rattachables).
        DB::table('projets')->insert([
            'code' => 'SANSPROJET', 'libelle' => 'Sans projet', 'actif' => true, 'ordre' => 999,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE revues_doyens ADD CONSTRAINT chk_revues_score CHECK (score IS NULL OR score <= 100)');
            DB::statement('ALTER TABLE projets_instantanes ADD CONSTRAINT chk_instantanes_avancement CHECK (avancement <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('projets_instantanes');
        Schema::dropIfExists('notes_projet');
        Schema::dropIfExists('points_attention');
        Schema::dropIfExists('revues_doyens');
        Schema::dropIfExists('projets');
    }
};
