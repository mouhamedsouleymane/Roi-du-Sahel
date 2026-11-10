<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'guard_name',
        'group',
        'display_name',
        'description',
    ];

    /**
     * Dictionnaire complet et centralisé de tous les modules de l'application
     * regroupés par domaine fonctionnel.
     *
     * @return array<string, array{title: string, icon: string, description: string, modules: array<string, array{name: string, icon: string, description: string}>}>
     */
    public static function modulesCatalog(): array
    {
        return [
            'administration' => [
                'title' => 'Administration & Système',
                'icon' => '🏛️',
                'description' => 'Configuration globale, années scolaires, périodes et métriques système',
                'modules' => [
                    'settings' => [
                        'name' => 'Paramètres Établissement',
                        'icon' => '⚙️',
                        'description' => 'Identité de l\'école, coordonnées, devise et configuration générale',
                    ],
                    'academic-years' => [
                        'name' => 'Années Scolaires',
                        'icon' => '📅',
                        'description' => 'Création, activation et clôture des années scolaires',
                    ],
                    'periods' => [
                        'name' => 'Périodes (Trimestres / Semestres)',
                        'icon' => '⏳',
                        'description' => 'Découpage du calendrier pédagogique et verrouillage des périodes',
                    ],
                    'stats' => [
                        'name' => 'Statistiques & Analyses',
                        'icon' => '📈',
                        'description' => 'Tableaux de bord analytiques, taux de réussite et rapports globaux',
                    ],
                ],
            ],
            'iam' => [
                'title' => 'Utilisateurs & Sécurité',
                'icon' => '👥',
                'description' => 'Comptes utilisateurs, habilitations et rôles d\'accès',
                'modules' => [
                    'users' => [
                        'name' => 'Comptes Utilisateurs',
                        'icon' => '👤',
                        'description' => 'Création, réinitialisation et affectation des comptes',
                    ],
                    'roles' => [
                        'name' => 'Rôles & Habilitations',
                        'icon' => '🛡️',
                        'description' => 'Définition des profils de postes et matrice des droits CRUD',
                    ],
                ],
            ],
            'academique' => [
                'title' => 'Structure Académique',
                'icon' => '📚',
                'description' => 'Organisation scolaire : cycles, niveaux, classes et matières',
                'modules' => [
                    'cycles-levels' => [
                        'name' => 'Cycles & Niveaux',
                        'icon' => '🏫',
                        'description' => 'Cycles d\'enseignement (Primaire, Collège, Lycée) et niveaux associés',
                    ],
                    'classes' => [
                        'name' => 'Classes & Salles',
                        'icon' => '🚪',
                        'description' => 'Gestion des divisions de classes, effectifs et salles',
                    ],
                    'subjects' => [
                        'name' => 'Matières & Coefficients',
                        'icon' => '📖',
                        'description' => 'Catalogue des disciplines enseignées et barèmes de coefficients',
                    ],
                ],
            ],
            'scolarite' => [
                'title' => 'Scolarité & Inscriptions',
                'icon' => '🎓',
                'description' => 'Élèves, inscriptions annuelles, parents et corps professoral',
                'modules' => [
                    'students' => [
                        'name' => 'Fiches Élèves',
                        'icon' => '🎓',
                        'description' => 'Dossier administratif, matricule, photo et données d\'état civil',
                    ],
                    'enrollments' => [
                        'name' => 'Inscriptions & Réinscriptions',
                        'icon' => '📋',
                        'description' => 'Affectation des élèves aux classes pour l\'année académique',
                    ],
                    'pre-enrollments' => [
                        'name' => 'Pré-inscriptions Web',
                        'icon' => '🌐',
                        'description' => 'Candidatures soumises en ligne, validation et conversion',
                    ],
                    'guardians' => [
                        'name' => 'Parents & Tuteurs',
                        'icon' => '👨‍👩‍👧',
                        'description' => 'Répertoire des tuteurs légaux, contacts d\'urgence et liens familiaux',
                    ],
                    'teachers' => [
                        'name' => 'Enseignants & Professeurs',
                        'icon' => '👨‍🏫',
                        'description' => 'Dossiers du personnel enseignant et spécialités',
                    ],
                ],
            ],
            'pedagogie' => [
                'title' => 'Pédagogie, Notes & Présences',
                'icon' => '📝',
                'description' => 'Emplois du temps, notes, bulletins officiels et registre des présences',
                'modules' => [
                    'assignments' => [
                        'name' => 'Affectations de Cours',
                        'icon' => '🔗',
                        'description' => 'Attribution des matières et classes aux professeurs',
                    ],
                    'schedules' => [
                        'name' => 'Emplois du Temps',
                        'icon' => '⏱️',
                        'description' => 'Grille horaire hebdomadaire par classe et par enseignant',
                    ],
                    'evaluations' => [
                        'name' => 'Évaluations & Notes',
                        'icon' => '📝',
                        'description' => 'Interrogations, devoirs, examens et bordereaux de notes',
                    ],
                    'report-cards' => [
                        'name' => 'Bulletins Scolaires',
                        'icon' => '📄',
                        'description' => 'Calcul des moyennes, rangs, appréciations et génération PDF',
                    ],
                    'attendances' => [
                        'name' => 'Présences & Absences',
                        'icon' => '✔️',
                        'description' => 'Feuilles d\'appel quotidiennes, retards et justifications',
                    ],
                ],
            ],
            'finance' => [
                'title' => 'Comptabilité & Finances',
                'icon' => '💳',
                'description' => 'Frais de scolarité, facturation, encaissements et suivi des dépenses',
                'modules' => [
                    'fee-settings' => [
                        'name' => 'Configuration des Frais',
                        'icon' => '🏷️',
                        'description' => 'Types de frais, échéanciers et grilles tarifaires par niveau',
                    ],
                    'invoices' => [
                        'name' => 'Factures Scolaires',
                        'icon' => '🧾',
                        'description' => 'Émission des factures périodiques et suivi des soldes dus',
                    ],
                    'payments' => [
                        'name' => 'Paiements & Encaissements',
                        'icon' => '💰',
                        'description' => 'Enregistrement des règlements, reçus de caisse et justificatifs',
                    ],
                    'expenses' => [
                        'name' => 'Dépenses & Sorties de Caisse',
                        'icon' => '💸',
                        'description' => 'Bons de dépense, charges d\'exploitation et trésorerie',
                    ],
                    'expense-categories' => [
                        'name' => 'Catégories de Dépenses',
                        'icon' => '📁',
                        'description' => 'Rubriques comptables des dépenses de fonctionnement',
                    ],
                ],
            ],
            'communication' => [
                'title' => 'Communication Institutionnelle',
                'icon' => '📢',
                'description' => 'Annonces officielles et canaux de diffusion directe',
                'modules' => [
                    'whatsapp' => [
                        'name' => 'Annonces WhatsApp',
                        'icon' => '💬',
                        'description' => 'Campagnes de diffusion, convocations et notifications WhatsApp',
                    ],
                ],
            ],
        ];
    }

    /**
     * Actions CRUD standards.
     *
     * @return array<string, array{label: string, icon: string, color: string}>
     */
    public static function crudActions(): array
    {
        return [
            'view' => [
                'label' => 'Afficher',
                'verb' => 'Consulter / Voir',
                'icon' => '👁️',
                'color' => 'blue',
            ],
            'create' => [
                'label' => 'Ajouter',
                'verb' => 'Créer / Enregistrer',
                'icon' => '➕',
                'color' => 'emerald',
            ],
            'edit' => [
                'label' => 'Modifier',
                'verb' => 'Mettre à jour / Éditer',
                'icon' => '✏️',
                'color' => 'amber',
            ],
            'delete' => [
                'label' => 'Supprimer',
                'verb' => 'Supprimer / Clôturer',
                'icon' => '🗑️',
                'color' => 'red',
            ],
        ];
    }

    /**
     * Action CRUD associée à la permission (view, create, edit, delete).
     */
    public function getActionAttribute(): ?string
    {
        if (preg_match('/^(view|create|edit|delete)-(.*)$/', $this->name, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Slug du module associé à la permission.
     */
    public function getModuleAttribute(): ?string
    {
        if (preg_match('/^(view|create|edit|delete)-(.*)$/', $this->name, $matches)) {
            return $matches[2];
        }

        return $this->group;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_has_permissions');
    }
}
