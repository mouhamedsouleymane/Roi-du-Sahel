<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AppUpdateApiTest extends TestCase
{
    /**
     * Test que l'API de version répond correctement.
     */
    public function test_app_version_endpoint_returns_json(): void
    {
        Config::set('app_update.latest_version', '1.0.2');
        Config::set('app_update.latest_build', 3);
        Config::set('app_update.min_supported_version', '1.0.0');

        $response = $this->getJson('/api/v1/app/version?version=1.0.0&build=1');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'has_update' => true,
                'force_update' => false,
                'latest_version' => '1.0.2',
                'latest_build' => 3,
            ]);
    }

    /**
     * Test qu'une version obsolète déclenche une mise à jour obligatoire.
     */
    public function test_app_version_detects_forced_update(): void
    {
        Config::set('app_update.latest_version', '2.0.0');
        Config::set('app_update.latest_build', 10);
        Config::set('app_update.min_supported_version', '1.5.0');

        $response = $this->getJson('/api/v1/app/version?version=1.2.0&build=5');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'has_update' => true,
                'force_update' => true,
            ]);
    }

    /**
     * Test qu'une application à jour ne nécessite aucune action.
     */
    public function test_app_version_reports_no_update_when_up_to_date(): void
    {
        Config::set('app_update.latest_version', '1.0.1');
        Config::set('app_update.latest_build', 2);

        $response = $this->getJson('/api/v1/app/version?version=1.0.1&build=2');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'has_update' => false,
                'force_update' => false,
            ]);
    }

    /**
     * Test que l'URL de téléchargement retourne le fichier APK ou redirige.
     */
    public function test_app_download_endpoint_serves_or_redirects(): void
    {
        $response = $this->get('/api/v1/app/download');

        $localApkPath = public_path('downloads/app-release.apk');
        if (is_file($localApkPath) && is_readable($localApkPath)) {
            $response->assertOk();
            $this->assertStringContainsString('android.package-archive', (string) $response->headers->get('content-type'));
        } else {
            $response->assertRedirect();
        }
    }
}
