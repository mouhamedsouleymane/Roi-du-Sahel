<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\SchoolMessage;
use App\Models\Student;
use Carbon\Carbon;

class InternalMessagingService
{
    /**
     * 1. AUTOMATISATION : Notification immédiate lors d'une absence ou d'un retard à l'appel.
     */
    public function notifyAttendance(Attendance $attendance, ?int $senderId = null): void
    {
        if (! in_array($attendance->status, ['ABSENT', 'RETARD'], true)) {
            return;
        }

        $student = Student::with(['guardians', 'enrollments.schoolClass'])->find($attendance->student_id);
        if (! $student || $student->guardians->isEmpty()) {
            return;
        }

        $category = $attendance->status === 'RETARD' ? 'RETARD' : 'ABSENCE';
        $dateStr = $attendance->attendance_date instanceof Carbon
            ? $attendance->attendance_date->format('d/m/Y')
            : Carbon::parse((string) $attendance->attendance_date)->format('d/m/Y');

        $className = $student->enrollments->last()?->schoolClass?->name ?? 'Classe';
        $statusLabel = $attendance->status === 'RETARD' ? 'en retard' : 'absent(e)';
        $subjectLine = $attendance->status === 'RETARD'
            ? "Retard signalé · {$student->first_name} {$student->last_name}"
            : "Information importante · Absence de {$student->first_name}";

        $sessionInfo = $attendance->session ? " ({$attendance->session})" : '';
        $body = "Votre enfant {$student->first_name} {$student->last_name} ({$className}) a été déclaré(e) {$statusLabel} le {$dateStr}{$sessionInfo}. "
            .'Veuillez contacter l\'administration depuis la messagerie interne pour toute justification ou information complémentaire.';

        foreach ($student->guardians as $guardian) {
            // Éviter les doublons pour le même appel du jour
            $alreadySent = SchoolMessage::where('guardian_id', $guardian->id)
                ->where('student_id', $student->id)
                ->where('category', $category)
                ->whereDate('created_at', now()->toDateString())
                ->where('subject', $subjectLine)
                ->exists();

            if (! $alreadySent) {
                SchoolMessage::create([
                    'sender_id' => null, // Message officiel émis par l'administration de l'établissement
                    'recipient_id' => $guardian->user_id,
                    'guardian_id' => $guardian->id,
                    'student_id' => $student->id,
                    'class_id' => $attendance->class_id,
                    'category' => $category,
                    'subject' => $subjectLine,
                    'body' => $body,
                    'is_from_school' => true,
                    'is_automated' => true,
                    'is_broadcast' => false,
                    'is_read' => false,
                    'metadata' => [
                        'attendance_id' => $attendance->id,
                        'recorded_by_id' => $senderId,
                        'date' => $dateStr,
                        'status' => $attendance->status,
                    ],
                ]);
            }
        }
    }

    /**
     * 2. AUTOMATISATION : Notification lors de la publication officielle d'un bulletin scolaire.
     */
    public function notifyReportCardPublished(ReportCard $reportCard, ?int $senderId = null): void
    {
        $reportCard->loadMissing(['student.guardians', 'period', 'schoolClass']);
        $student = $reportCard->student;
        if (! $student || $student->guardians->isEmpty()) {
            return;
        }

        $periodName = $reportCard->period?->name ?? 'Période';
        $className = $reportCard->schoolClass?->name ?? 'Classe';
        $avg = number_format((float) $reportCard->general_average, 2, ',', ' ');
        $rankInfo = $reportCard->rank ? " (Rang : {$reportCard->rank}/{$reportCard->total_students})" : '';

        $subjectLine = "Bulletin disponible · {$periodName} - {$student->first_name}";
        $body = "Le bulletin officiel du {$periodName} pour {$student->first_name} {$student->last_name} ({$className}) est désormais disponible. "
            ."Moyenne générale : {$avg}/20{$rankInfo}. Consultez et téléchargez le bulletin PDF directement depuis la rubrique Bulletins.";

        foreach ($student->guardians as $guardian) {
            SchoolMessage::create([
                'sender_id' => $senderId,
                'recipient_id' => $guardian->user_id,
                'guardian_id' => $guardian->id,
                'student_id' => $student->id,
                'class_id' => $reportCard->class_id,
                'category' => 'BULLETIN',
                'subject' => $subjectLine,
                'body' => $body,
                'is_from_school' => true,
                'is_automated' => true,
                'is_broadcast' => false,
                'is_read' => false,
                'metadata' => [
                    'report_card_id' => $reportCard->id,
                    'period_name' => $periodName,
                    'average' => (float) $reportCard->general_average,
                ],
            ]);
        }
    }

    /**
     * 3. AUTOMATISATION : Notification lors de l'enregistrement d'un paiement de scolarité.
     */
    public function notifyPaymentReceived(Payment $payment, ?int $senderId = null): void
    {
        $payment->loadMissing(['invoice.student.guardians', 'invoice.feeType']);
        $invoice = $payment->invoice;
        $student = $invoice?->student;
        if (! $student || $student->guardians->isEmpty()) {
            return;
        }

        $amountFormatted = number_format((float) $payment->amount, 0, ',', ' ');
        $feeName = $invoice->feeType?->name ?? 'Frais de scolarité';
        $remaining = max(0, (float) $invoice->amount_due - (float) $invoice->amount_paid);
        $remainingFormatted = number_format($remaining, 0, ',', ' ');

        $subjectLine = "Paiement enregistré ({$amountFormatted} FCFA) · Reçu disponible";
        $body = "Un versement de {$amountFormatted} FCFA a été enregistré pour {$student->first_name} {$student->last_name} au titre de : {$feeName} "
            ."(Reçu N° {$payment->receipt_number}). Solde restant sur cette facture : {$remainingFormatted} FCFA.";

        foreach ($student->guardians as $guardian) {
            SchoolMessage::create([
                'sender_id' => $senderId,
                'recipient_id' => $guardian->user_id,
                'guardian_id' => $guardian->id,
                'student_id' => $student->id,
                'category' => 'SCOLARITE',
                'subject' => $subjectLine,
                'body' => $body,
                'is_from_school' => true,
                'is_automated' => true,
                'is_broadcast' => false,
                'is_read' => false,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'receipt_number' => $payment->receipt_number,
                ],
            ]);
        }
    }

    /**
     * 4. AUTOMATISATION PLANIFIÉE : Rappel d'échéance de scolarité dans la messagerie interne.
     */
    public function sendPaymentReminder(
        int $guardianId,
        ?int $recipientUserId,
        int $studentId,
        string $studentName,
        string $invoiceTitle,
        float $amountRemaining,
        string $dueDate,
        ?int $invoiceId = null
    ): SchoolMessage {
        $formattedAmount = number_format($amountRemaining, 0, ',', ' ').' FCFA';
        $subjectLine = "Rappel administratif · Échéance scolarité ({$studentName})";
        $body = "Sauf règlement récent de votre part, nous vous rappelons l'échéance concernant {$studentName} : "
            ."{$invoiceTitle} — Solde restant dû : {$formattedAmount} (Date d'échéance : {$dueDate}). "
            .'Vous pouvez consulter le détail et vos reçus dans la rubrique Scolarité.';

        return SchoolMessage::create([
            'sender_id' => null,
            'recipient_id' => $recipientUserId,
            'guardian_id' => $guardianId,
            'student_id' => $studentId,
            'category' => 'SCOLARITE',
            'subject' => $subjectLine,
            'body' => $body,
            'is_from_school' => true,
            'is_automated' => true,
            'is_broadcast' => false,
            'is_read' => false,
            'metadata' => [
                'invoice_id' => $invoiceId,
                'amount_remaining' => $amountRemaining,
                'due_date' => $dueDate,
            ],
        ]);
    }

    /**
     * 5. DIFFUSION INSTITUTIONNELLE : Réunion de parents, Examens, Convocations, Annonces.
     */
    public function broadcastAnnouncement(
        string $title,
        string $content,
        string $category = 'ANNONCE',
        string $target = 'all',
        ?int $classId = null,
        ?int $guardianId = null,
        ?int $studentId = null,
        ?int $senderId = null
    ): int {
        $query = Guardian::query()->with('students.enrollments');

        if ($guardianId) {
            $query->where('id', $guardianId);
        } elseif ($target === 'class' && $classId) {
            $query->whereHas('students.enrollments', fn ($q) => $q->where('class_id', $classId));
        } elseif (in_array($target, ['maternelle', 'primaire', 'college', 'lycee'], true)) {
            $cycleCode = strtoupper($target);
            $query->whereHas('students.enrollments.schoolClass.level.cycle', fn ($q) => $q->where('code', $cycleCode));
        }

        $guardians = $query->get();
        $count = 0;

        foreach ($guardians as $guardian) {
            SchoolMessage::create([
                'sender_id' => $senderId,
                'recipient_id' => $guardian->user_id,
                'guardian_id' => $guardian->id,
                'student_id' => $studentId ?? $guardian->students->first()?->id,
                'class_id' => $classId,
                'category' => strtoupper($category),
                'subject' => $title,
                'body' => $content,
                'is_from_school' => true,
                'is_automated' => false,
                'is_broadcast' => $guardianId === null,
                'is_read' => false,
            ]);
            $count++;
        }

        return $count;
    }
}
