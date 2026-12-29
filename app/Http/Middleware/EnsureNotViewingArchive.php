<?php

namespace App\Http\Middleware;

use App\Models\AcademicYear;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotViewingArchive
{
    /**
     * Block write operations when the user is browsing an inactive/archived academic year in session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ! $request->routeIs('academic-years.*', 'logout', 'login')
            && AcademicYear::isViewingArchive()
        ) {
            $message = "Mode Consultation Historique (lecture seule) : revenez à l'année scolaire active pour effectuer des modifications.";

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect()->back()->with('error', $message);
        }

        return $next($request);
    }
}
