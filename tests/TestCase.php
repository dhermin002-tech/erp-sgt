<?php

namespace Tests;

use App\Models\Projet;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** PROJETS-001 : toute tâche web exige un projet existant ; le chef de projet en est membre. */
    protected function projetDeTest(?User $chef = null): Projet
    {
        $projet = Projet::firstOrCreate(['code' => 'TEST'], ['libelle' => 'Projet de test']);
        if ($chef && $projet->chef_projet_id !== $chef->id) {
            $projet->update(['chef_projet_id' => $chef->id]);
        }

        return $projet;
    }
}
