<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authentification mobile (par email, téléphone ou matricule).
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'nullable|string',
            'login' => 'nullable|string',
            'password' => 'required|string',
        ]);

        $identifier = trim($validated['email'] ?? $validated['login'] ?? '');

        if (empty($identifier)) {
            return response()->json([
                'success' => false,
                'message' => 'L\'identifiant de connexion est obligatoire.',
            ], 422);
        }

        // Recherche par email direct
        $user = User::with(['roles', 'teacher', 'guardian', 'student'])->where('email', $identifier)->first();

        // Recherche par téléphone
        if (! $user) {
            $user = User::with(['roles', 'teacher', 'guardian', 'student'])->where('phone', $identifier)->first();
        }

        // Recherche par matricule élève
        if (! $user) {
            $student = Student::where('matricule', $identifier)->first();
            if ($student && $student->user_id) {
                $user = User::with(['roles', 'teacher', 'guardian', 'student'])->find($student->user_id);
            }
        }

        // Recherche par matricule enseignant
        if (! $user) {
            $teacher = Teacher::where('matricule', $identifier)->first();
            if ($teacher && $teacher->user_id) {
                $user = User::with(['roles', 'teacher', 'guardian', 'student'])->find($teacher->user_id);
            }
        }

        // Recherche par téléphone tuteur
        if (! $user) {
            $guardian = Guardian::where('phone_primary', $identifier)->orWhere('phone_secondary', $identifier)->first();
            if ($guardian && $guardian->user_id) {
                $user = User::with(['roles', 'teacher', 'guardian', 'student'])->find($guardian->user_id);
            }
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Identifiants incorrects. Veuillez vérifier votre adresse email ou numéro et mot de passe.',
            ], 422);
        }

        [$roleCode, $roleName, $matricule, $errorResponse] = $this->resolveUserRolePayload($user);
        if ($errorResponse) {
            return $errorResponse;
        }

        // Créer un jeton d'accès sécurisé (valide 90 jours)
        $token = ApiToken::createForUser($user, 'mobile_flutter', 90);

        return response()->json([
            'success' => true,
            'message' => 'Connexion réussie.',
            'token' => $token->token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? $user->guardian?->phone_primary,
                'role' => $roleCode,
                'role_name' => $roleName,
                'matricule' => $matricule,
            ],
        ]);
    }

    /**
     * Profil de l'utilisateur connecté.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Non authentifié.'], 401);
        }

        [$roleCode, $roleName, $matricule, $errorResponse] = $this->resolveUserRolePayload($user);
        if ($errorResponse) {
            return $errorResponse;
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? $user->guardian?->phone_primary,
                'role' => $roleCode,
                'role_name' => $roleName,
                'matricule' => $matricule,
            ],
        ]);
    }

    /**
     * Détermine de manière unifiée le rôle principal (admin, teacher, parent, student).
     *
     * @return array{0: string, 1: string, 2: ?string, 3: ?JsonResponse}
     */
    private function resolveUserRolePayload(User $user): array
    {
        $roleName = $user->roles->first()?->name ?? 'Utilisateur';
        $roleCode = 'admin';
        $matricule = null;

        $adminRoles = [
            'Super Admin', 'Admin', 'Administrateur', 'Fondatrice',
            'Directeur', 'Censeur', 'Surveillant Général',
            'Comptable', 'Caissier', 'Secrétaire',
        ];

        if ($user->hasRole($adminRoles) || in_array($roleName, $adminRoles, true)) {
            $roleCode = 'admin';
        } elseif ($user->hasRole('Enseignant') || $user->teacher) {
            $roleCode = 'teacher';
            $matricule = $user->teacher?->matricule;
        } elseif ($user->hasRole('Parent') || $user->guardian) {
            $roleCode = 'parent';

            // Règle d'accès stricte : Un parent sans enfant ne peut jamais se connecter
            $guardian = $user->guardian ?? Guardian::where('user_id', $user->id)->first();
            $childrenCount = $guardian ? $guardian->students()->count() : 0;

            if ($childrenCount === 0) {
                return [
                    'parent',
                    $roleName,
                    null,
                    response()->json([
                        'success' => false,
                        'message' => 'Connexion refusée : Aucun élève n\'est rattaché à ce compte parent. L\'accès est strictement réservé aux parents ayant des enfants scolarisés au CSP Les Rois du Sahel.',
                    ], 403),
                ];
            }
        } elseif ($user->hasRole('Élève') || $user->student) {
            $roleCode = 'student';
            $matricule = $user->student?->matricule;
        } else {
            $roleCode = 'admin';
        }

        return [$roleCode, $roleName, $matricule, null];
    }

    /**
     * Mise à jour sécurisée du mot de passe de l'utilisateur connecté via l'API mobile.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Le mot de passe actuel est obligatoire.',
            'password.required' => 'Le nouveau mot de passe est obligatoire.',
            'password.min' => 'Le nouveau mot de passe doit comporter au moins 6 caractères.',
            'password.confirmed' => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ]);

        $user = $request->user();

        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Votre mot de passe a été modifié avec succès.',
        ]);
    }

    /**
     * Déconnexion mobile.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token) {
            ApiToken::where('token', $token)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Déconnexion effectuée avec succès.',
        ]);
    }
}
