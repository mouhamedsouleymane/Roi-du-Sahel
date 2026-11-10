<?php

namespace App\Console\Commands;

use App\Services\InternalMessagingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SendInternalPaymentReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'messages:send-payment-reminders {--days=3 : Nombre de jours avant ou après échéance} {--type=all : Type de facture (all, scolarite, inscription)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envoie des rappels automatiques dans la messagerie interne (Web & Mobile) aux parents ayant des factures impayées ou partielles';

    public function handle(InternalMessagingService $messaging): int
    {
        $this->info("🚀 Démarrage de l'envoi automatique des rappels de scolarité dans la messagerie interne...");

        if (! Schema::hasTable('invoices') || ! Schema::hasTable('guardians') || ! Schema::hasTable('school_messages')) {
            $this->warn('⚠️ Les tables nécessaires (invoices / guardians / school_messages) ne sont pas encore présentes.');

            return Command::SUCCESS;
        }

        $unpaidInvoices = DB::table('invoices')
            ->join('students', 'invoices.student_id', '=', 'students.id')
            ->join('fee_types', 'invoices.fee_type_id', '=', 'fee_types.id')
            ->join('student_guardian', 'students.id', '=', 'student_guardian.student_id')
            ->join('guardians', 'student_guardian.guardian_id', '=', 'guardians.id')
            ->whereIn('invoices.status', ['IMPAYEE', 'PARTIELLE'])
            ->whereRaw('(invoices.amount_due - invoices.amount_paid) > 0')
            ->select(
                'invoices.id as invoice_id',
                'invoices.invoice_number',
                'invoices.amount_due',
                'invoices.amount_paid',
                'invoices.due_date',
                'fee_types.name as fee_type_name',
                'students.id as student_id',
                'students.first_name as student_first_name',
                'students.last_name as student_last_name',
                'guardians.id as guardian_id',
                'guardians.user_id as guardian_user_id'
            )
            ->get();

        $count = 0;
        foreach ($unpaidInvoices as $inv) {
            $studentName = "{$inv->student_first_name} {$inv->student_last_name}";
            $remaining = (float) $inv->amount_due - (float) $inv->amount_paid;
            $dueDate = $inv->due_date ? date('d/m/Y', strtotime($inv->due_date)) : 'Échéance en cours';
            $title = "Facture {$inv->invoice_number} ({$inv->fee_type_name})";

            $messaging->sendPaymentReminder(
                guardianId: (int) $inv->guardian_id,
                recipientUserId: $inv->guardian_user_id ? (int) $inv->guardian_user_id : null,
                studentId: (int) $inv->student_id,
                studentName: $studentName,
                invoiceTitle: $title,
                amountRemaining: $remaining,
                dueDate: $dueDate,
                invoiceId: (int) $inv->invoice_id
            );

            $count++;
        }

        $this->info("✅ {$count} rappel(s) de paiement enregistrés dans la messagerie interne (synchronisés sur Web & Mobile).");

        return Command::SUCCESS;
    }
}
