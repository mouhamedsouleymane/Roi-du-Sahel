<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\ReportCard;
use App\Models\SchoolMessage;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentPortalController extends Controller
{
    /**
     * Display the parent portal dashboard aligned with the mobile experience.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $activeYear = AcademicYear::getActive();

        // Trouver le tuteur lié à l'utilisateur connecté
        $guardian = Guardian::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        // Prévisualisation pour les administrateurs
        if (! $guardian && $request->has('guardian_id')) {
            $guardian = Guardian::find($request->query('guardian_id'));
        }

        $children = collect();
        if ($guardian) {
            $children = $guardian->students()
                ->with(['enrollments' => function ($q) use ($activeYear) {
                    $q->where('academic_year_id', $activeYear?->id ?? 0)
                        ->where('status', 'VALIDE')
                        ->with('schoolClass.level.cycle');
                }])
                ->get();
        } else {
            // Fallback pour prévisualisation admin si aucun tuteur n'est lié
            $children = Student::with(['enrollments' => function ($q) use ($activeYear) {
                $q->where('academic_year_id', $activeYear?->id ?? 0)
                    ->where('status', 'VALIDE')
                    ->with('schoolClass.level.cycle');
            }])
                ->limit(3)
                ->get();
        }

        $selectedStudentId = $request->query('student_id', $children->first()?->id);
        $selectedStudent = $children->firstWhere('id', $selectedStudentId) ?? $children->first();

        $reportCards = collect();
        $attendances = collect();
        $invoices = collect();
        $grades = collect();
        $payments = collect();
        $messages = collect();
        $unreadCount = 0;

        $kpis = [
            'average_formatted' => 'En attente',
            'average_short' => '-',
            'present_today' => true,
            'absences_count' => 0,
            'lates_count' => 0,
            'evaluations_count' => 0,
            'total_due' => 0,
            'total_paid' => 0,
            'unpaid_fcfa' => 0,
            'is_paid' => true,
        ];

        if ($selectedStudent) {
            $activeYearId = $activeYear?->id ?? 0;

            // Bulletins officiels publiés (uniquement année active)
            $reportCards = ReportCard::with(['period', 'schoolClass'])
                ->where('student_id', $selectedStudent->id)
                ->where('is_published', true)
                ->whereHas('period', fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->orderByDesc('created_at')
                ->get();

            // Présences & Absences
            $attendances = Attendance::with(['subject'])
                ->where('student_id', $selectedStudent->id)
                ->where('academic_year_id', $activeYearId)
                ->orderByDesc('attendance_date')
                ->limit(25)
                ->get();

            // Notes et évaluations continues récentes (uniquement année active)
            $grades = Grade::with(['evaluation.subject', 'evaluation.period', 'evaluation.teacher.user'])
                ->where('student_id', $selectedStudent->id)
                ->whereHas('evaluation.period', fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->latest()
                ->limit(20)
                ->get();

            // Factures et historique des règlements
            $invoices = Invoice::with(['feeType', 'payments'])
                ->where('student_id', $selectedStudent->id)
                ->where('academic_year_id', $activeYear?->id ?? 0)
                ->get();

            $payments = $invoices->flatMap->payments->sortByDesc('payment_date')->values();

            // Messages internes (messagerie school_messages pour ce tuteur / cet élève)
            $messagesQuery = SchoolMessage::with(['sender'])
                ->where(function ($q) use ($guardian, $selectedStudent, $user) {
                    $q->where(function ($sub) use ($guardian, $user) {
                        if ($guardian) {
                            $sub->where('guardian_id', $guardian->id);
                        }
                        $sub->orWhere('recipient_id', $user->id);
                    });

                    if ($selectedStudent) {
                        $q->where(function ($sub) use ($selectedStudent) {
                            $sub->where('student_id', $selectedStudent->id)
                                ->orWhereNull('student_id');
                        });
                    }
                })
                ->orderByDesc('created_at')
                ->limit(30);

            $messages = $messagesQuery->get();
            $unreadCount = $messages->where('is_read', false)->count();

            // ── Calcul des indicateurs clés (KPIs) ────────────────────────
            $isOutOfTen = (bool) ($selectedStudent->enrollments->first()?->schoolClass?->isPrimaire() || $selectedStudent->enrollments->first()?->schoolClass?->isMaternelle());
            $scale = $isOutOfTen ? 10 : 20;

            // Moyenne : bulletin publié le plus récent, ou moyenne des notes enregistrées
            $latestReportCardAvg = $reportCards->first()?->general_average;
            $avgScore = $latestReportCardAvg !== null
                ? (float) $latestReportCardAvg
                : $grades->where('is_absent', false)->whereNotNull('score')->avg('score');

            $avgFormatted = $avgScore !== null
                ? number_format($avgScore, 2, ',', ' ').' / '.$scale
                : 'En attente';

            $avgShort = $avgScore !== null
                ? number_format($avgScore, 1, ',', '')
                : '-';

            // Présence du jour
            $todayStr = now()->toDateString();
            $todayAttendance = Attendance::where('student_id', $selectedStudent->id)
                ->whereDate('attendance_date', $todayStr)
                ->latest()
                ->first();
            $presentToday = $todayAttendance ? ($todayAttendance->status === 'PRESENT') : true;

            $absencesCount = $attendances->where('status', 'ABSENT')->count();
            $latesCount = $attendances->where('status', 'RETARD')->count();

            $due = (float) $invoices->sum('amount_due');
            $paid = (float) $invoices->sum('amount_paid');
            $unpaid = max(0, $due - $paid);

            $kpis = [
                'average_formatted' => $avgFormatted,
                'average_short' => $avgShort,
                'scale' => $scale,
                'present_today' => $presentToday,
                'absences_count' => $absencesCount,
                'lates_count' => $latesCount,
                'evaluations_count' => $grades->count(),
                'total_due' => (int) $due,
                'total_paid' => (int) $paid,
                'unpaid_fcfa' => (int) $unpaid,
                'is_paid' => $unpaid <= 0,
                'messages_count' => $messages->count(),
                'unread_count' => $unreadCount,
            ];
        }

        $schoolPhone = SchoolSetting::get('school_phone', '+227 90 00 11 22');
        $schoolWhatsApp = SchoolSetting::get('whatsapp_number', '+22790001122');
        $schoolEmail = SchoolSetting::get('school_email', 'contact@roisdusahel.ne');

        return view('portal.parent', compact(
            'guardian',
            'children',
            'selectedStudent',
            'reportCards',
            'attendances',
            'grades',
            'invoices',
            'payments',
            'messages',
            'unreadCount',
            'kpis',
            'schoolPhone',
            'schoolWhatsApp',
            'schoolEmail',
            'activeYear'
        ));
    }
}
