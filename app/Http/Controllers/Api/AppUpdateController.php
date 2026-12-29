<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppUpdateController extends Controller
{
    /**
     * Vérifie la disponibilité d'une mise à jour pour l'application mobile.
     * Priorité : Paramètres en base (school_settings) → repli automatique sur config/app_update.php (.env).
     */
    public function check(Request $request): JsonResponse
    {
        $currentVersion = $request->query('version');
        $currentBuild = (int) $request->query('build', 0);

        $hasSettingsTable = Schema::hasTable('school_settings');

        $dbVersion = $hasSettingsTable ? SchoolSetting::get('mobile_latest_version') : null;
        $dbBuild = $hasSettingsTable ? SchoolSetting::get('mobile_latest_build') : null;
        $dbMinVersion = $hasSettingsTable ? SchoolSetting::get('mobile_min_version') : null;
        $dbForce = $hasSettingsTable ? SchoolSetting::get('mobile_force_update') : null;
        $dbApkUrl = $hasSettingsTable ? SchoolSetting::get('mobile_apk_url') : null;
        $dbChangelog = $hasSettingsTable ? SchoolSetting::get('mobile_changelog') : null;
        $dbReleaseDate = $hasSettingsTable ? SchoolSetting::get('mobile_release_date') : null;

        $latestVersion = filled($dbVersion) ? (string) $dbVersion : (string) config('app_update.latest_version', '1.0.1');
        $latestBuild = filled($dbBuild) ? (int) $dbBuild : (int) config('app_update.latest_build', 2);
        $minVersion = filled($dbMinVersion) ? (string) $dbMinVersion : (string) config('app_update.min_supported_version', '1.0.0');
        $forceUpdate = $dbForce !== null ? (bool) $dbForce : (bool) config('app_update.force_update', false);
        $apkUrl = filled($dbApkUrl) ? (string) $dbApkUrl : (string) config('app_update.apk_url', url('/api/v1/app/download'));
        $changelog = filled($dbChangelog) ? (string) $dbChangelog : (string) config('app_update.changelog', 'Mise à jour disponible.');
        $releaseDate = filled($dbReleaseDate) ? (string) $dbReleaseDate : (string) config('app_update.release_date', now()->toDateString());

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

        if (is_file($localApkPath) && is_readable($localApkPath)) {
            return response()->download($localApkPath, 'LesRoisDuSahel.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        $fallbackUrl = (string) config('app_update.apk_url', 'https://lesroisdusahel.site.je/downloads/app-release.apk');

        return redirect()->away($fallbackUrl);
    }
}
