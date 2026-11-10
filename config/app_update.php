<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuration des Mises à Jour de l'Application Mobile
    |--------------------------------------------------------------------------
    |
    | Utilisé par le service de mise à jour automatique (OTA Update) de Flutter.
    |
    */

    'latest_version' => env('APP_MOBILE_LATEST_VERSION', '1.0.1'),
    'latest_build' => (int) env('APP_MOBILE_LATEST_BUILD', 2),
    'min_supported_version' => env('APP_MOBILE_MIN_VERSION', '1.0.0'),
    'force_update' => (bool) env('APP_MOBILE_FORCE_UPDATE', false),
    'apk_url' => env('APP_MOBILE_APK_URL', 'https://lesroisdusahel.site.je/downloads/app-release.apk'),
    'changelog' => env('APP_MOBILE_CHANGELOG', 'Mise à jour automatique et améliorations de performances.'),
    'release_date' => env('APP_MOBILE_RELEASE_DATE', '2026-11-08'),
];
