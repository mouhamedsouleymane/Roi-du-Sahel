<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            ['code' => 'MATH', 'name' => 'Mathématiques', 'category' => 'scientifique'],
            ['code' => 'FRAN', 'name' => 'Français', 'category' => 'littéraire'],
            ['code' => 'PC', 'name' => 'Physique - Chimie', 'category' => 'scientifique'],
            ['code' => 'SVT', 'name' => 'Sciences de la Vie et de la Terre (SVT)', 'category' => 'scientifique'],
            ['code' => 'HIST_GEO', 'name' => 'Histoire - Géographie', 'category' => 'littéraire'],
            ['code' => 'ANG', 'name' => 'Anglais', 'category' => 'langues'],
            ['code' => 'PHIL', 'name' => 'Philosophie', 'category' => 'littéraire'],
            ['code' => 'ECM', 'name' => 'Éducation Civique et Morale (ECM)', 'category' => 'littéraire'],
            ['code' => 'EPS', 'name' => 'Éducation Physique et Sportive (EPS)', 'category' => 'sport'],
            ['code' => 'INFO', 'name' => 'Informatique & Technologies', 'category' => 'scientifique'],
            ['code' => 'ARABE', 'name' => 'Langue Arabe', 'category' => 'langues'],
            ['code' => 'EFS', 'name' => 'Économie Familiale et Sociale (EFS)', 'category' => 'général'],

            // Matières du cycle Primaire (alignées sur les emplois du temps officiels)
            ['code' => 'LANG', 'name' => 'Langage', 'category' => 'littéraire'],
            ['code' => 'LECT', 'name' => 'Lecture', 'category' => 'littéraire'],
            ['code' => 'ECRIT', 'name' => 'Écriture', 'category' => 'littéraire'],
            ['code' => 'DICTEE', 'name' => 'Dictée', 'category' => 'littéraire'],
            ['code' => 'GRAM', 'name' => 'Grammaire', 'category' => 'littéraire'],
            ['code' => 'CONJ', 'name' => 'Conjugaison', 'category' => 'littéraire'],
            ['code' => 'ORTH', 'name' => 'Orthographe', 'category' => 'littéraire'],
            ['code' => 'VOCAB', 'name' => 'Vocabulaire', 'category' => 'littéraire'],
            ['code' => 'EXPR_ECR', 'name' => 'Expression écrite / Rédaction', 'category' => 'littéraire'],
            ['code' => 'RECIT', 'name' => 'Récitation / Chant', 'category' => 'littéraire'],
            ['code' => 'DESSIN', 'name' => 'Dessin / ASC', 'category' => 'littéraire'],
            ['code' => 'APP_TECH', 'name' => 'APP / Technologie', 'category' => 'scientifique'],
            ['code' => 'SCI_NAT', 'name' => 'Sciences naturelles', 'category' => 'scientifique'],
            ['code' => 'SCI_PHYS', 'name' => 'Sciences physiques', 'category' => 'scientifique'],
            ['code' => 'REMED', 'name' => 'Remédiation / Consolidation', 'category' => 'littéraire'],
            ['code' => 'EVAL_DIAG', 'name' => 'Évaluation diagnostique', 'category' => 'scientifique'],
        ];

        foreach ($subjects as $subject) {
            Subject::firstOrCreate(
                ['code' => $subject['code']],
                $subject
            );
        }
    }
}
