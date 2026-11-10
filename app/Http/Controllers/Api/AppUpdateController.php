<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppUpdateController extends Controller
{
    /**
     * Vérifie la disponibilité d'une mise à jour pour l'application mobile.
     */
    public function check(Request $request): JsonResponse
    {
        $currentVersion = $request->query('version');
        $currentBuild = (int) $request->query('build', 0);

        $latestVersion = (string) config('app_update.latest_version', '1.0.1');
        $latestBuild = (int) config('app_update.latest_build', 2);
        $minVersion = (string) config('app_update.min_supported_version', '1.0.0');
        $forceUpdate = (bool) config('app_update.force_update', false);
        $apkUrl = (string) config('app_update.apk_url', url('/api/v1/app/download'));
        $changelog = (string) config('app_update.changelog', 'Mise à jour disponible.');
        $releaseDate = (string) config('app_update.release_date', now()->toDateString());

        // Détection de la mise à jour par numéro de build ou par sémantique de version
        $hasUpdate = $currentBuild > 0
            ? ($latestBuild > $currentBuild)
            : ($currentVersion ? version_compare($currentVersion, $latestVersion, '<') : false);

        // Forçage si version actuelle inférieure au minimum supporté ou forçage global actif
        $isForced = $forceUpdate || ($currentVersion && version_compare($currentVersion, $minVersion, '<'));

        return response()->json([
            'success' => true,
            'has_update' => $hasUpdate,
            'force_update' => $isForced,
            'latest_version' => $latestVersion,
            'latest_build' => $latestBuild,
            'min_supported_version' => $minVersion,
            'apk_url' => $apkUrl,
            'changelog' => $changelog,
            'release_date' => $releaseDate,
        ]);
    }

    /**
     * Téléchargement direct ou redirection vers le fichier APK de production.
     */
    public function download(): BinaryFileResponse|RedirectResponse
    {
        $localApkPath = public_path('downloads/app-release.apk');

        if (file_exists($localApkPath)) {
            return response()->download($localApkPath, 'LesRoisDuSahel.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        $fallbackUrl = (string) config('app_update.apk_url', 'https://lesroisdusahel.site.je/downloads/app-release.apk');

        return redirect()->away($fallbackUrl);
    }
}
