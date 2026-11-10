<?php

use App\Console\Commands\SendInternalPaymentReminders;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes & Task Scheduler (Automatisation Interne Web & Mobile)
|--------------------------------------------------------------------------
*/

// Planification automatique hebdomadaire des rappels d'impayés de scolarité (chaque Lundi à 08h00)
Schedule::command(SendInternalPaymentReminders::class)
    ->weeklyOn(1, '08:00')
    ->name('internal-weekly-payment-reminders')
    ->withoutOverlapping();

// Planification automatique de fin de mois (le 28 du mois à 09h00)
Schedule::command(SendInternalPaymentReminders::class, ['--days=2'])
    ->monthlyOn(28, '09:00')
    ->name('internal-monthly-end-reminders')
    ->withoutOverlapping();
