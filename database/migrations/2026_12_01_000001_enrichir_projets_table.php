<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// PROJETS-001 (SGT #394) — fiche projet complète. Statut en VARCHAR (revue BDD B4),
// projet technique « Sans projet » marqué par technique = 1 (B13).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projets', function (Blueprint $table) {
            $table->string('client', 120)->nullable()->after('libelle');
            $table->text('objectif')->nullable()->after('client');
            $table->text('description')->nullable()->after('objectif');
            $table->string('statut', 20)->default('en_cours')->after('description');
            $table->char('mode_gouvernance', 1)->nullable()->after('statut');
            $table->foreignId('chef_projet_id')->nullable()->after('mode_gouvernance')
                ->constrained('users')->restrictOnDelete();
            $table->date('date_debut')->nullable();
            $table->date('date_cible')->nullable();
            $table->date('date_livraison')->nullable();
            $table->unsignedBigInteger('budget_fcfa')->nullable();
            $table->string('depot_git', 255)->nullable();
            $table->string('url_production', 255)->nullable();
            $table->boolean('technique')->default(false);
            $table->softDeletes();
            $table->index(['statut', 'ordre']);
        });

        DB::table('projets')->where('code', 'SANSPROJET')->update(['technique' => true]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE projets ADD CONSTRAINT chk_projets_mode CHECK (mode_gouvernance IS NULL OR mode_gouvernance IN ('A','B'))");
            DB::statement('ALTER TABLE projets ADD CONSTRAINT chk_projets_dates CHECK (date_cible IS NULL OR date_debut IS NULL OR date_cible >= date_debut)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE projets DROP CHECK chk_projets_mode');
            DB::statement('ALTER TABLE projets DROP CHECK chk_projets_dates');
        }
        Schema::table('projets', function (Blueprint $table) {
            $table->dropForeign(['chef_projet_id']);
            $table->dropIndex(['statut', 'ordre']);
            $table->dropColumn([
                'client', 'objectif', 'description', 'statut', 'mode_gouvernance', 'chef_projet_id',
                'date_debut', 'date_cible', 'date_livraison', 'budget_fcfa', 'depot_git',
                'url_production', 'technique', 'deleted_at',
            ]);
        });
    }
};
