<?php

use App\Http\Controllers\Api\AppUpdateController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\SchoolApiController;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - CSP Les Rois du Sahel
|--------------------------------------------------------------------------
|
| Version 1 des endpoints pour l'application mobile Flutter et intégrations.
|
*/

Route::prefix('v1')->group(function () {
    // Statut & santé de l'API
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'school' => 'CSP Les Rois du Sahel',
            'version' => 'v1',
            'timestamp' => now()->toIso8601String(),
        ]);
    })->name('api.v1.health');

    // Mises à jour OTA de l'application mobile
    Route::get('/app/version', [AppUpdateController::class, 'check'])->name('api.v1.app.version');
    Route::get('/app/download', [AppUpdateController::class, 'download'])->name('api.v1.app.download');

    // Authentification publique
    Route::post('/login', [AuthController::class, 'login'])->name('api.v1.login');

    // Routes protégées par jeton Bearer
    Route::middleware([AuthenticateApiToken::class])->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('api.v1.user');
        Route::put('/password', [AuthController::class, 'updatePassword'])->name('api.v1.password.update');
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.logout');

        // Tableau de bord dynamique multi-rôles
        Route::get('/dashboard', [DashboardApiController::class, 'index'])->name('api.v1.dashboard');

        // Emplois du temps
        Route::get('/schedules', [DashboardApiController::class, 'schedules'])->name('api.v1.schedules');

        // Notes & Évaluations
        Route::get('/grades', [DashboardApiController::class, 'grades'])->name('api.v1.grades');

        // Bulletins scolaires officiels
        Route::get('/report-cards', [SchoolApiController::class, 'reportCards'])->name('api.v1.report-cards');

        // Modules Écoles : Classes & Élèves
        Route::get('/classes', [SchoolApiController::class, 'classes'])->name('api.v1.classes');
        Route::get('/classes/{classId}/students', [SchoolApiController::class, 'classStudents'])->name('api.v1.classes.students');

        // Feuilles d'appel & Pointage des présences
        Route::get('/attendances', [SchoolApiController::class, 'getAttendances'])->name('api.v1.attendances.get');
        Route::post('/attendances', [SchoolApiController::class, 'saveAttendances'])->name('api.v1.attendances.save');
        Route::get('/student-attendances', [SchoolApiController::class, 'studentAttendances'])->name('api.v1.student-attendances');

        // Saisie des évaluations et notes
        Route::get('/evaluations/options', [SchoolApiController::class, 'evaluationOptions'])->name('api.v1.evaluations.options');
        Route::post('/evaluations/record', [SchoolApiController::class, 'recordEvaluationWithGrades'])->name('api.v1.evaluations.record');
        Route::get('/evaluations/{id}', [SchoolApiController::class, 'evaluationDetails'])->name('api.v1.evaluations.details');
        Route::post('/evaluations/{id}/grades', [SchoolApiController::class, 'updateEvaluationGrades'])->name('api.v1.evaluations.grades.update');

        // Finances & Scolarité
        Route::get('/finances', [SchoolApiController::class, 'finances'])->name('api.v1.finances');

        // Discipline & Signalement
        Route::post('/discipline/report', [SchoolApiController::class, 'reportDiscipline'])->name('api.v1.discipline.report');

        // Messagerie interne & Notifications (Web <-> Mobile)
        Route::get('/messages', [SchoolApiController::class, 'messages'])->name('api.v1.messages.index');
        Route::post('/messages', [SchoolApiController::class, 'sendMessage'])->name('api.v1.messages.store');
        Route::put('/messages/{id}', [SchoolApiController::class, 'updateMessage'])->name('api.v1.messages.update');
        Route::delete('/messages/{id}', [SchoolApiController::class, 'deleteMessage'])->name('api.v1.messages.destroy');
        Route::post('/messages/{id}/read', [SchoolApiController::class, 'markMessageRead'])->name('api.v1.messages.read');
    });
});
