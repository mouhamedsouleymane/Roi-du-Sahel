<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Définition des Rôles Système
        $roles = [
            'Super Admin' => [
                'display_name' => 'Super Administrateur',
                'description' => 'Administrateur Général du Système avec accès total et sans restriction.',
            ],
            'Fondatrice' => [
                'display_name' => 'Fondatrice / Promoteur',
                'description' => 'Promoteur / Fondatrice du Complexe Scolaire Privé Les Rois du Sahel (droit de regard global).',
            ],
            'Directeur' => [
                'display_name' => 'Directeur Général',
                'description' => 'Directeur Général / Proviseur — supervision académique, pédagogique et administrative.',
            ],
            'Censeur' => [
                'display_name' => 'Censeur des Études',
                'description' => 'Responsable Pédagogique — organisation des cours, examens, notes, bulletins et emplois du temps.',
            ],
            'Surveillant Général' => [
                'display_name' => 'Surveillant Général',
                'description' => 'Responsable de la Discipline, de l\'assiduité, de l\'appel en classe et des présences.',
            ],
            'Secrétaire' => [
                'display_name' => 'Secrétaire Administratif',
                'description' => 'Accueil, dossiers élèves, gestion des inscriptions et correspondance scolaire.',
            ],
            'Comptable' => [
                'display_name' => 'Comptable Principal',
                'description' => 'Responsable Financier — facturation scolaire, suivi de trésorerie et dépenses de l\'établissement.',
            ],
            'Caissier' => [
                'display_name' => 'Caissier de Scolarité',
                'description' => 'Encaissement des versements de scolarité et délivrance des reçus de caisse.',
            ],
            'Enseignant' => [
                'display_name' => 'Corps Enseignant',
                'description' => 'Professeurs — saisie des notes, évaluations continues et pointage des présences en classe.',
            ],
            'Parent' => [
                'display_name' => 'Parent d\'Élève / Tuteur',
                'description' => 'Parents et tuteurs légaux — accès au portail de suivi et à l\'application mobile.',
            ],
            'Élève' => [
                'display_name' => 'Élève Inscrit',
                'description' => 'Élève inscrit — accès à son emploi du temps, notes et devoirs.',
            ],
        ];

        foreach ($roles as $roleName => $meta) {
            Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                [
                    'display_name' => $meta['display_name'],
                    'description' => $meta['description'],
                ]
            );
        }

        // 2. Génération automatique des 4 Permissions CRUD pour CHAQUE Module
        $catalog = Permission::modulesCatalog();
        $crudActions = Permission::crudActions();

        $allCreatedPermissions = [];

        foreach ($catalog as $groupKey => $groupData) {
            foreach ($groupData['modules'] as $moduleSlug => $moduleData) {
                foreach ($crudActions as $actionKey => $actionData) {
                    $permName = "{$actionKey}-{$moduleSlug}";
                    $displayName = "{$actionData['label']} : {$moduleData['name']}";
                    $description = "Droit de {$actionData['verb']} dans le module {$moduleData['name']} ({$groupData['title']}).";

                    $permission = Permission::updateOrCreate(
                        ['name' => $permName, 'guard_name' => 'web'],
                        [
                            'group' => $groupKey,
                            'display_name' => $displayName,
                            'description' => $description,
                        ]
                    );

                    $allCreatedPermissions[$permName] = $permission;
                }
            }
        }

        // 3. Permissions historiques conservées pour rétro-compatibilité
        $legacyPermissions = [
            ['name' => 'manage-settings', 'group' => 'administration', 'display_name' => 'Gérer les Paramètres Établissement (Alias)'],
            ['name' => 'manage-academic-years', 'group' => 'administration', 'display_name' => 'Gérer les Années Scolaires (Alias)'],
            ['name' => 'manage-users', 'group' => 'iam', 'display_name' => 'Gérer les Utilisateurs et Rôles (Alias)'],
            ['name' => 'manage-cycles-levels', 'group' => 'academique', 'display_name' => 'Gérer les Cycles et Niveaux (Alias)'],
            ['name' => 'manage-classes', 'group' => 'academique', 'display_name' => 'Gérer les Classes (Alias)'],
            ['name' => 'manage-subjects', 'group' => 'academique', 'display_name' => 'Gérer les Matières et Coefficients (Alias)'],
            ['name' => 'enroll-students', 'group' => 'scolarite', 'display_name' => 'Inscrire et Réinscrire les Élèves (Alias)'],
            ['name' => 'enter-grades', 'group' => 'pedagogie', 'display_name' => 'Saisir les Notes d\'Évaluations (Alias)'],
            ['name' => 'generate-report-cards', 'group' => 'pedagogie', 'display_name' => 'Générer les Bulletins Scolaires (Alias)'],
            ['name' => 'manage-payments', 'group' => 'finance', 'display_name' => 'Enregistrer les Paiements (Alias)'],
            ['name' => 'view-financial-reports', 'group' => 'finance', 'display_name' => 'Consulter les Rapports Financiers (Alias)'],
            ['name' => 'record-attendance', 'group' => 'discipline', 'display_name' => 'Saisir l\'Appel et les Absences (Alias)'],
            ['name' => 'manage-discipline', 'group' => 'discipline', 'display_name' => 'Gérer les Sanctions Disciplinaires (Alias)'],
        ];

        foreach ($legacyPermissions as $legacy) {
            $permission = Permission::updateOrCreate(
                ['name' => $legacy['name'], 'guard_name' => 'web'],
                [
                    'group' => $legacy['group'],
                    'display_name' => $legacy['display_name'],
                ]
            );
            $allCreatedPermissions[$legacy['name']] = $permission;
        }

        // 4. Définition des habilitations standards par rôle
        $roleAssignments = [
            'Super Admin' => array_keys($allCreatedPermissions),

            'Fondatrice' => array_merge(
                $this->getActionsForModules(['view'], array_keys($this->flattenModules($catalog))),
                ['view-financial-reports', 'manage-settings']
            ),

            'Directeur' => array_merge(
                // Affichage complet
                $this->getActionsForModules(['view'], array_keys($this->flattenModules($catalog))),
                // CRUD complet pédagogique, académique et inscriptions
                $this->getActionsForModules(['create', 'edit', 'delete'], [
                    'settings', 'academic-years', 'periods', 'stats',
                    'cycles-levels', 'classes', 'subjects',
                    'students', 'enrollments', 'pre-enrollments', 'guardians', 'teachers',
                    'assignments', 'schedules', 'evaluations', 'report-cards', 'attendances',
                    'whatsapp',
                ]),
                // Alias compatibles
                ['manage-settings', 'manage-academic-years', 'manage-cycles-levels', 'manage-classes', 'manage-subjects', 'enroll-students', 'enter-grades', 'generate-report-cards', 'record-attendance', 'view-financial-reports']
            ),

            'Censeur' => array_merge(
                // CRUD complet pédagogie & emploi du temps
                $this->getActionsForModules(['view', 'create', 'edit', 'delete'], [
                    'assignments', 'schedules', 'evaluations', 'report-cards', 'attendances',
                    'classes', 'subjects',
                ]),
                // Consultation structure et acteurs
                $this->getActionsForModules(['view'], [
                    'students', 'teachers', 'guardians', 'cycles-levels', 'academic-years', 'periods', 'stats',
                ]),
                ['enter-grades', 'generate-report-cards', 'record-attendance', 'manage-classes', 'manage-subjects']
            ),

            'Surveillant Général' => array_merge(
                // CRUD Présences
                $this->getActionsForModules(['view', 'create', 'edit', 'delete'], [
                    'attendances',
                ]),
                // Consultation
                $this->getActionsForModules(['view'], [
                    'students', 'guardians', 'teachers', 'classes', 'schedules',
                ]),
                // WhatsApp envoi
                $this->getActionsForModules(['view', 'create'], ['whatsapp']),
                ['record-attendance', 'manage-discipline']
            ),

            'Secrétaire' => array_merge(
                // CRUD Élèves, Inscriptions, Pré-inscriptions, Parents
                $this->getActionsForModules(['view', 'create', 'edit', 'delete'], [
                    'students', 'enrollments', 'pre-enrollments', 'guardians',
                ]),
                // Consultation
                $this->getActionsForModules(['view'], [
                    'classes', 'subjects', 'schedules', 'report-cards', 'attendances',
                ]),
                $this->getActionsForModules(['view', 'create'], ['whatsapp']),
                ['enroll-students']
            ),

            'Comptable' => array_merge(
                // CRUD complet Finances
                $this->getActionsForModules(['view', 'create', 'edit', 'delete'], [
                    'fee-settings', 'invoices', 'payments', 'expenses', 'expense-categories',
                ]),
                // Consultation scolarité & académique nécessaire
                $this->getActionsForModules(['view'], [
                    'students', 'enrollments', 'stats', 'academic-years', 'classes',
                ]),
                ['manage-payments', 'view-financial-reports']
            ),

            'Caissier' => array_merge(
                // Encaissements & Factures
                $this->getActionsForModules(['view', 'create'], [
                    'payments', 'invoices',
                ]),
                // Consultation
                $this->getActionsForModules(['view'], [
                    'fee-settings', 'students', 'enrollments',
                ]),
                ['manage-payments']
            ),

            'Enseignant' => array_merge(
                // Notes & Appel
                $this->getActionsForModules(['view', 'create', 'edit'], [
                    'evaluations', 'attendances',
                ]),
                // Consultation
                $this->getActionsForModules(['view'], [
                    'classes', 'subjects', 'schedules', 'assignments', 'students',
                ]),
                ['enter-grades', 'record-attendance']
            ),

            // ──────────────────────────────────────────────────────────────────
            // Rôle PARENT : portail de suivi en lecture seule pour les tuteurs
            // ──────────────────────────────────────────────────────────────────
            'Parent' => $this->getActionsForModules(['view'], [
                // Enfant & scolarité
                'students',       // Consulter la fiche de l'élève
                'enrollments',    // Voir la classe et l'inscription en cours
                'report-cards',   // Consulter les bulletins de notes
                'evaluations',    // Voir les évaluations et résultats
                'attendances',    // Suivre les absences et retards
                'schedules',      // Consulter l'emploi du temps
                // Finances
                'invoices',       // Voir les factures de scolarité
                'payments',       // Consulter les reçus et historique des paiements
            ]),

            // ──────────────────────────────────────────────────────────────────
            // Rôle ÉLÈVE : portail personnel (lecture seule)
            // ──────────────────────────────────────────────────────────────────
            'Élève' => $this->getActionsForModules(['view'], [
                'students',       // Sa propre fiche
                'report-cards',   // Ses bulletins
                'evaluations',    // Ses évaluations
                'attendances',    // Ses présences
                'schedules',      // Son emploi du temps
            ]),
        ];

        // 5. Synchronisation des permissions pour chaque rôle
        foreach ($roleAssignments as $roleName => $permNames) {
            $role = Role::firstWhere('name', $roleName);
            if ($role) {
                $permissionIds = Permission::whereIn('name', $permNames)->pluck('id')->toArray();
                $role->permissions()->sync($permissionIds);
            }
        }

        // 6. Utilisateur Administrateur Principal par défaut
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@roisdusahel.ne'],
            [
                'name' => 'Administrateur Principal',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $adminUser->assignRole('Super Admin');
    }

    /**
     * Génère la liste des permissions correspondantes aux actions et modules demandés.
     *
     * @param  array<string>  $actions
     * @param  array<string>  $modules
     * @return array<string>
     */
    protected function getActionsForModules(array $actions, array $modules): array
    {
        $perms = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $perms[] = "{$action}-{$module}";
            }
        }

        return $perms;
    }

    /**
     * Récupère la liste plate de tous les modules du catalogue.
     *
     * @param  array<string, array{modules: array<string, mixed>}>  $catalog
     * @return array<string, mixed>
     */
    protected function flattenModules(array $catalog): array
    {
        $all = [];
        foreach ($catalog as $group) {
            foreach ($group['modules'] as $slug => $data) {
                $all[$slug] = $data;
            }
        }

        return $all;
    }
}
