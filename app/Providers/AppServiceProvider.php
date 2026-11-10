<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Services\InternalMessagingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Pont automatique entre les autorisations Laravel (@can, Gate, authorize) et les permissions DB
        Gate::before(function ($user, string $ability) {
            if (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo($ability)) {
                return true;
            }

            return null;
        });

        // Automatisation des notifications internes (Absences, Retards, Paiements)
        Attendance::saved(function (Attendance $attendance): void {
            if (($attendance->wasRecentlyCreated || $attendance->wasChanged('status'))
                && in_array($attendance->status, ['ABSENT', 'RETARD'], true)
                && Schema::hasTable('school_messages')) {
                app(InternalMessagingService::class)->notifyAttendance($attendance, auth()->id());
            }
        });

        Payment::created(function (Payment $payment): void {
            if (Schema::hasTable('school_messages')) {
                app(InternalMessagingService::class)->notifyPaymentReceived($payment, auth()->id());
            }
        });

        ReportCard::saved(function (ReportCard $reportCard): void {
            if (($reportCard->wasRecentlyCreated || $reportCard->wasChanged('general_average'))
                && Schema::hasTable('school_messages')) {
                app(InternalMessagingService::class)->notifyReportCardPublished($reportCard, auth()->id());
            }
        });
    }
}
