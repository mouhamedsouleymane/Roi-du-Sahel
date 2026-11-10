<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Jeton d\'authentification manquant (Bearer token requis).',
            ], 401);
        }

        $apiToken = ApiToken::with('user.roles')->where('token', $token)->first();

        if (! $apiToken || ! $apiToken->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Jeton d\'authentification invalide ou expiré.',
            ], 401);
        }

        // Mettre à jour la date de dernière utilisation
        $apiToken->updateQuietly(['last_used_at' => now()]);

        // Définir l'utilisateur connecté
        Auth::setUser($apiToken->user);
        $request->setUserResolver(fn () => $apiToken->user);

        return $next($request);
    }
}
