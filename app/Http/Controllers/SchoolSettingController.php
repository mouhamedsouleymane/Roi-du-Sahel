<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolSettingController extends Controller
{
    /**
     * Display school settings page.
     */
    public function index(): View
    {
        abort_unless(auth()->user()?->can('view-settings') || auth()->user()?->can('manage-settings'), 403, 'Accès non autorisé aux paramètres.');

        $settings = SchoolSetting::where('group', '!=', 'mobile_app')->get()->groupBy('group');

        $mobileUpdate = [
            'latest_version' => (string) (SchoolSetting::get('mobile_latest_version') ?: config('app_update.latest_version', '1.0.1')),
            'latest_build' => (int) (SchoolSetting::get('mobile_latest_build') ?: config('app_update.latest_build', 2)),
            'min_supported_version' => (string) (SchoolSetting::get('mobile_min_version') ?: config('app_update.min_supported_version', '1.0.0')),
            'force_update' => SchoolSetting::get('mobile_force_update') !== null
                ? (bool) SchoolSetting::get('mobile_force_update')
                : (bool) config('app_update.force_update', false),
            'apk_url' => (string) (SchoolSetting::get('mobile_apk_url') ?: config('app_update.apk_url', url('/api/v1/app/download'))),
            'changelog' => (string) (SchoolSetting::get('mobile_changelog') ?: config('app_update.changelog', '')),
            'release_date' => (string) (SchoolSetting::get('mobile_release_date') ?: config('app_update.release_date', now()->toDateString())),
            'using_db' => SchoolSetting::where('group', 'mobile_app')->exists(),
        ];

        $localApkPath = public_path('downloads/app-release.apk');
        $apkInfo = [
            'exists' => is_file($localApkPath),
            'size_mb' => is_file($localApkPath) ? round(filesize($localApkPath) / (1024 * 1024), 2) : null,
            'updated_at' => is_file($localApkPath) ? date('d/m/Y à H:i', filemtime($localApkPath)) : null,
        ];

        return view('settings.index', compact('settings', 'mobileUpdate', 'apkInfo'));
    }

    /**
     * Update school settings.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->can('edit-settings') || auth()->user()?->can('manage-settings'), 403, 'Accès non autorisé.');
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
        ]);

        foreach ($validated['settings'] as $key => $value) {
            $setting = SchoolSetting::where('key', $key)->first();
            if ($setting) {
                $setting->update(['value' => $value]);
            }
        }

        return redirect()->route('settings.index')->with('status', 'Paramètres de l\'établissement mis à jour avec succès.');
    }

    /**
     * Update mobile app OTA release metadata and optionally upload a new APK file.
     */
    public function updateMobileApp(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->can('edit-settings') || auth()->user()?->can('manage-settings'), 403, 'Accès non autorisé.');

        $validated = $request->validate([
            'latest_version' => 'required|string|max:30',
            'latest_build' => 'required|integer|min:1|max:999999',
            'min_supported_version' => 'required|string|max:30',
            'force_update' => 'nullable|boolean',
            'apk_url' => 'nullable|url|max:255',
            'changelog' => 'nullable|string|max:2000',
            'release_date' => 'required|date',
            'apk_file' => 'nullable|file|max:153600',
        ]);

        if ($request->hasFile('apk_file')) {
            $file = $request->file('apk_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if ($ext !== 'apk') {
                return back()->withInput()->withErrors([
                    'apk_file' => 'Le fichier doit être au format .apk.',
                ]);
            }

            $downloadsDir = public_path('downloads');
            if (! is_dir($downloadsDir)) {
                mkdir($downloadsDir, 0755, true);
            }

            $file->move($downloadsDir, 'app-release.apk');
        }

        SchoolSetting::set('mobile_latest_version', trim($validated['latest_version']), 'mobile_app', 'string', 'Dernière version mobile');
        SchoolSetting::set('mobile_latest_build', (string) $validated['latest_build'], 'mobile_app', 'string', 'Dernier numéro de build mobile');
        SchoolSetting::set('mobile_min_version', trim($validated['min_supported_version']), 'mobile_app', 'string', 'Version minimale supportée');
        SchoolSetting::set('mobile_force_update', $request->boolean('force_update'), 'mobile_app', 'boolean', 'Forcer la mise à jour');
        SchoolSetting::set('mobile_apk_url', trim((string) ($validated['apk_url'] ?? '')), 'mobile_app', 'string', 'URL de téléchargement APK');
        SchoolSetting::set('mobile_changelog', trim((string) ($validated['changelog'] ?? '')), 'mobile_app', 'text', 'Notes de version');
        SchoolSetting::set('mobile_release_date', $validated['release_date'], 'mobile_app', 'string', 'Date de publication');

        $apkMsg = $request->hasFile('apk_file') ? ' Nouvel APK (app-release.apk) déployé.' : '';

        return redirect()->route('settings.index')
            ->with('status', "Version mobile v{$validated['latest_version']} (build {$validated['latest_build']}) publiée avec succès.{$apkMsg}");
    }

    /**
     * Reset mobile app settings in DB to fall back to .env / config/app_update.php.
     */
    public function resetMobileApp(): RedirectResponse
    {
        abort_unless(auth()->user()?->can('edit-settings') || auth()->user()?->can('manage-settings'), 403, 'Accès non autorisé.');

        SchoolSetting::where('group', 'mobile_app')->delete();

        return redirect()->route('settings.index')
            ->with('status', 'Paramètres de mise à jour mobile réinitialisés sur les valeurs du fichier .env.');
    }
}
