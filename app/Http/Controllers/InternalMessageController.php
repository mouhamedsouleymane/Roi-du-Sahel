<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Teacher;
use App\Services\InternalMessagingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InternalMessageController extends Controller
{
    /**
     * Administration des rôles ayant accès à la supervision globale.
     */
    protected array $adminRoles = [
        'Super Admin',
        'Directeur',
        'Censeur',
        'Surveillant Général',
        'Secrétaire',
        'Comptable',
        'Fondatrice',
    ];

    /**
     * Formate l'horodatage de liste de discussions façon WhatsApp Web (ex: 14:27, Hier, Lundi, 28/10/2026).
     */
    protected function formatWhatsAppListTime(?Carbon $date): string
    {
        if (! $date) {
            return '';
        }
        if ($date->isToday()) {
            return $date->format('H:i');
        }
        if ($date->isYesterday()) {
            return 'Hier';
        }
        if ($date->greaterThan(now()->subDays(6))) {
            return ucfirst($date->locale('fr')->isoFormat('dddd'));
        }

        return $date->format('d/m/Y');
    }

    /**
     * Formate l'étiquette de séparateur de date dans le fil de discussion façon WhatsApp Web.
     */
    protected function formatWhatsAppDateDivider(?Carbon $date): string
    {
        if (! $date) {
            return 'Aujourd\'hui';
        }
        if ($date->isToday()) {
            return 'Aujourd\'hui';
        }
        if ($date->isYesterday()) {
            return 'Hier';
        }

        return $date->format('d/m/Y');
    }

    /**
     * Transforme un modèle SchoolMessage en objet enrichi prêt pour Blade et Alpine.js (JSON).
     */
    protected function transformMessage(SchoolMessage $msg, bool $isAdmin, ?int $recipientsCount = null, ?int $readCount = null): object
    {
        $isMine = ($isAdmin && $msg->is_from_school) || (! $isAdmin && ! $msg->is_from_school);
        $senderName = $msg->is_from_school
            ? ($msg->sender?->name ?? 'Direction CSP Les Rois du Sahel')
            : ($msg->guardian ? trim($msg->guardian->first_name.' '.$msg->guardian->last_name) : ($msg->sender?->name ?? 'Enseignant'));

        $senderRole = $msg->is_from_school
            ? 'school'
            : ($msg->guardian_id ? 'parent' : 'teacher');

        $studentName = $msg->student
            ? trim($msg->student->first_name.' '.$msg->student->last_name)
            : null;

        return (object) [
            'id' => $msg->id,
            'guardian_id' => $msg->guardian_id,
            'student_id' => $msg->student_id,
            'student_name' => $studentName,
            'sender_name' => $senderName,
            'sender_role' => $senderRole,
            'category' => $msg->category ?? 'MESSAGE',
            'subject' => $msg->subject,
            'body' => $msg->body,
            'is_from_school' => (bool) $msg->is_from_school,
            'is_automated' => (bool) $msg->is_automated,
            'is_broadcast' => (bool) $msg->is_broadcast,
            'is_read' => (bool) $msg->is_read,
            'is_mine' => $isMine,
            'created_at' => $msg->created_at,
            'time' => $msg->created_at?->format('H:i') ?? now()->format('H:i'),
            'date_key' => $msg->created_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'date_label' => $this->formatWhatsAppDateDivider($msg->created_at),
            'recipients_count' => $recipientsCount,
            'read_count' => $readCount,
        ];
    }

    /**
     * Charge uniquement les 50 derniers messages d'une conversation spécifique (ultra-rapide).
     */
    protected function loadMessagesForConversation(Builder $baseQuery, string $conversationId, bool $isAdmin): Collection
    {
        if ($conversationId === 'broadcast') {
            $rawBroadcasts = (clone $baseQuery)
                ->with(['guardian', 'student', 'sender'])
                ->where('is_broadcast', true)
                ->latest()
                ->limit($isAdmin ? 150 : 50)
                ->get();

            if ($isAdmin) {
                return $rawBroadcasts
                    ->groupBy(fn (SchoolMessage $m) => ($m->subject ?? '').'|'.($m->body ?? '').'|'.($m->category ?? '').'|'.$m->created_at?->format('Y-m-d H:i'))
                    ->take(40)
                    ->map(function ($group) use ($isAdmin) {
                        /** @var SchoolMessage $first */
                        $first = $group->first();

                        return $this->transformMessage(
                            $first,
                            $isAdmin,
                            $group->count(),
                            $group->where('is_read', true)->count()
                        );
                    })
                    ->reverse()
                    ->values();
            }

            return $rawBroadcasts
                ->map(fn (SchoolMessage $m) => $this->transformMessage($m, $isAdmin))
                ->reverse()
                ->values();
        }

        if (str_starts_with($conversationId, 'guardian_')) {
            $guardianId = (int) str_replace('guardian_', '', $conversationId);

            return (clone $baseQuery)
                ->with(['guardian', 'student', 'sender'])
                ->where('is_broadcast', false)
                ->where('guardian_id', $guardianId)
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (SchoolMessage $m) => $this->transformMessage($m, $isAdmin))
                ->reverse()
                ->values();
        }

        if (str_starts_with($conversationId, 'teacher_')) {
            $teacherUserId = (int) str_replace('teacher_', '', $conversationId);

            return (clone $baseQuery)
                ->with(['guardian', 'student', 'sender'])
                ->where('is_broadcast', false)
                ->whereNull('guardian_id')
                ->where(function ($q) use ($teacherUserId) {
                    $q->where('sender_id', $teacherUserId)
                        ->orWhere('recipient_id', $teacherUserId);
                })
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (SchoolMessage $m) => $this->transformMessage($m, $isAdmin))
                ->reverse()
                ->values();
        }

        if ($conversationId === 'direction') {
            $userId = auth()->id();

            return (clone $baseQuery)
                ->with(['guardian', 'student', 'sender'])
                ->where('is_broadcast', false)
                ->whereNull('guardian_id')
                ->where(function ($q) use ($userId) {
                    $q->where('sender_id', $userId)
                        ->orWhere('recipient_id', $userId);
                })
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (SchoolMessage $m) => $this->transformMessage($m, $isAdmin))
                ->reverse()
                ->values();
        }

        return collect();
    }

    /**
     * Affiche la boîte de messagerie interne (style WhatsApp Web) optimisée pour un chargement instantané.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole($this->adminRoles);

        $guardian = Guardian::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        $query = SchoolMessage::query()->latest();

        // ── 1. CONTRÔLE D'ACCÈS ET CLOISONNEMENT STRICT (DESTINATAIRES FINAUX) ──
        $isTeacher = ($user->hasRole('Enseignant') || $user->teacher) && ! $isAdmin;

        if ($user->hasRole('Parent') || ($guardian && ! $isAdmin)) {
            // Côté Parent : il reçoit TOUS ses messages (y compris les alertes importantes d'absence, retard et bulletins de ses enfants), mais JAMAIS les signalements internes DISCIPLINE
            $query->where(function ($q) use ($guardian, $user) {
                if ($guardian) {
                    $q->where('guardian_id', $guardian->id);
                }
                $q->orWhere('recipient_id', $user->id)
                    ->orWhere('sender_id', $user->id);
            })->where('category', '!=', 'DISCIPLINE');
        } elseif ($user->hasRole('Élève') || $user->student) {
            $query->where('recipient_id', $user->id)
                ->whereNotIn('category', ['ABSENCE', 'RETARD', 'DISCIPLINE']);
        } elseif ($isTeacher) {
            $query->where(function ($q) use ($user) {
                $q->where('recipient_id', $user->id)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('sender_id', $user->id)
                            ->where('is_automated', false);
                    });
            })
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        } else {
            // Côté Administration : on n'affiche PAS les alertes automatiques (absences/bulletins) dans le chat pour ne pas encombrer les discussions
            $query->whereNotIn('category', ['ABSENCE', 'RETARD', 'BULLETIN']);

            if ($request->filled('category')) {
                $query->where('category', strtoupper((string) $request->query('category')));
            }
            if ($request->filled('guardian_id')) {
                $query->where('guardian_id', (int) $request->query('guardian_id'));
            }
            if ($request->filled('class_id')) {
                $query->where('class_id', (int) $request->query('class_id'));
            }
        }

        // ── CHARGEMENT À LA DEMANDE D'UNE SEULE CONVERSATION (AJAX ULTRA-RAPIDE) ──
        if ($request->filled('load_conversation')) {
            $convId = (string) $request->query('load_conversation');
            $messages = $this->loadMessagesForConversation($query, $convId, $isAdmin);

            return response()->json([
                'success' => true,
                'conversation' => $convId,
                'messages' => $messages,
            ]);
        }

        // Sur WhatsApp, seuls les messages REÇUS de l'interlocuteur comptent comme "non lus"
        $unreadSqlCondition = $isAdmin
            ? 'CASE WHEN is_read = 0 AND is_from_school = 0 THEN 1 ELSE 0 END'
            : 'CASE WHEN is_read = 0 AND is_from_school = 1 THEN 1 ELSE 0 END';

        // ── 2. AGRÉGATION SQL RAPIDE DES DISCUSSIONS (SANS CHARGER LES 1700 MESSAGES EN MÉMOIRE) ──
        $directQuery = (clone $query)->where('is_broadcast', false);

        $guardianSummaries = (clone $directQuery)
            ->reorder()
            ->whereNotNull('guardian_id')
            ->selectRaw("
                guardian_id,
                MAX(id) as latest_message_id,
                SUM({$unreadSqlCondition}) as unread_count
            ")
            ->groupBy('guardian_id')
            ->orderByDesc('latest_message_id')
            ->limit(45)
            ->get()
            ->keyBy('guardian_id');

        $selectedDiscussionId = $request->query('conversation');
        $selectedGuardianId = null;
        if ($selectedDiscussionId && str_starts_with($selectedDiscussionId, 'guardian_')) {
            $selectedGuardianId = (int) str_replace('guardian_', '', $selectedDiscussionId);
        }

        $guardiansQuery = Guardian::with(['students.enrollments.schoolClass']);

        if (! $isAdmin && $guardian) {
            $guardiansList = $guardiansQuery->where('id', $guardian->id)->get();
        } elseif ($isAdmin) {
            $targetIds = $guardianSummaries->keys()->values();
            if ($selectedGuardianId && ! $targetIds->contains($selectedGuardianId)) {
                $targetIds->prepend($selectedGuardianId);
            }
            $guardiansList = $guardiansQuery->whereIn('id', $targetIds)->get();
        } else {
            $guardiansList = collect();
        }

        // Charger uniquement le DERNIER message de chaque discussion pour l'aperçu de la barre latérale (max 45 lignes !)
        $latestMessageIds = $guardianSummaries->pluck('latest_message_id')->filter()->values();
        $latestMessagesByGuardian = $latestMessageIds->isNotEmpty()
            ? SchoolMessage::whereIn('id', $latestMessageIds)->get()->keyBy('guardian_id')
            : collect();

        // Résumés des discussions directes avec les Enseignants (pour Admin)
        $teacherUserSummaries = collect();
        $teachersByUserId = collect();
        $latestMessagesByTeacherUser = collect();

        if ($isAdmin) {
            $teacherUserIdsAll = Teacher::whereNotNull('user_id')->pluck('user_id')->filter()->unique()->values();
            if ($teacherUserIdsAll->isNotEmpty()) {
                $rawTeacherMsgs = (clone $directQuery)
                    ->reorder()
                    ->whereNull('guardian_id')
                    ->where(function ($q) use ($teacherUserIdsAll) {
                        $q->whereIn('sender_id', $teacherUserIdsAll)
                            ->orWhereIn('recipient_id', $teacherUserIdsAll);
                    })
                    ->orderByDesc('id')
                    ->limit(150)
                    ->get();

                $teacherUserIdsSet = $teacherUserIdsAll->flip();
                $groupedTeacherMsgs = $rawTeacherMsgs->groupBy(function (SchoolMessage $m) use ($teacherUserIdsSet) {
                    if ($m->sender_id && isset($teacherUserIdsSet[$m->sender_id])) {
                        return (int) $m->sender_id;
                    }

                    return (int) $m->recipient_id;
                })->filter(fn ($g, $uid) => $uid > 0);

                foreach ($groupedTeacherMsgs as $uid => $g) {
                    $latest = $g->first();
                    $unread = $g->where('is_from_school', false)->where('is_read', false)->count();
                    $teacherUserSummaries->put($uid, (object) [
                        'user_id' => $uid,
                        'latest_message_id' => $latest->id,
                        'unread_count' => $unread,
                    ]);
                    $latestMessagesByTeacherUser->put($uid, $latest);
                }

                $targetTeacherUserIds = $teacherUserSummaries->keys()->values();
                if ($selectedDiscussionId && str_starts_with($selectedDiscussionId, 'teacher_')) {
                    $selTuid = (int) str_replace('teacher_', '', $selectedDiscussionId);
                    if ($selTuid > 0 && ! $targetTeacherUserIds->contains($selTuid)) {
                        $targetTeacherUserIds->prepend($selTuid);
                    }
                }

                $teachersByUserId = Teacher::with('user')
                    ->whereIn('user_id', $targetTeacherUserIds)
                    ->get()
                    ->keyBy('user_id');
            }
        }

        // Déterminer quelle sera la discussion active par défaut AVANT de charger ses messages
        if (! $selectedDiscussionId) {
            if (! $isAdmin && $guardian) {
                $selectedDiscussionId = 'guardian_'.$guardian->id;
            } elseif ($isTeacher) {
                $selectedDiscussionId = 'direction';
            } elseif ($teacherUserSummaries->isNotEmpty() || $guardianSummaries->isNotEmpty()) {
                $latestTeacherId = $teacherUserSummaries->max('latest_message_id') ?? 0;
                $latestGuardianId = $guardianSummaries->max('latest_message_id') ?? 0;
                if ($latestTeacherId > $latestGuardianId) {
                    $firstTeacherUid = $teacherUserSummaries->sortByDesc('latest_message_id')->keys()->first();
                    $selectedDiscussionId = 'teacher_'.$firstTeacherUid;
                } else {
                    $firstGuardianId = $guardianSummaries->keys()->first();
                    $selectedDiscussionId = 'guardian_'.$firstGuardianId;
                }
            } else {
                $selectedDiscussionId = 'broadcast';
            }
        }

        // ── 3. CONSTRUIRE LA LISTE DES DISCUSSIONS ───────────────
        $discussions = collect();

        // A. Canal d'annonces officielles (broadcast)
        $latestBroadcastRaw = (clone $query)->where('is_broadcast', true)->first();
        $broadcastUnread = $isAdmin
            ? 0
            : (int) (clone $query)->reorder()->where('is_broadcast', true)->where('is_from_school', true)->where('is_read', false)->count();

        $broadcastMessages = ($selectedDiscussionId === 'broadcast' || $request->wantsJson() || $request->boolean('json'))
            ? $this->loadMessagesForConversation($query, 'broadcast', $isAdmin)
            : collect();

        $discussions->push([
            'id' => 'broadcast',
            'type' => 'broadcast',
            'title' => 'COMMUNICATION OFFICIELLE CSP',
            'subtitle' => 'Canal officiel • Direction, Censeur & Parents d\'Élèves',
            'phone' => null,
            'email' => null,
            'relationship' => 'Diffusion Institutionnelle',
            'students_list' => [],
            'avatar_text' => '📢',
            'avatar_bg' => 'from-amber-400 to-amber-500 text-purple-950 font-black',
            'avatar_ring' => 'ring-2 ring-amber-400/60',
            'latest_message_text' => $latestBroadcastRaw?->body ?? 'Bienvenue sur le canal d\'annonces officielles du CSP Les Rois du Sahel.',
            'latest_message_sender' => $latestBroadcastRaw ? ($isAdmin ? 'Vous' : 'Direction') : 'Direction',
            'latest_message_time' => $this->formatWhatsAppListTime($latestBroadcastRaw?->created_at),
            'latest_message_timestamp' => $latestBroadcastRaw?->created_at?->timestamp ?? now()->subYears(10)->timestamp,
            'latest_message_is_mine' => $isAdmin && $latestBroadcastRaw !== null,
            'latest_message_is_read' => (bool) ($latestBroadcastRaw?->is_read ?? true),
            'unread_count' => $broadcastUnread,
            'is_pinned' => true,
            'guardian_id' => null,
            'student_id' => null,
            'default_subject' => 'Annonce officielle',
            'messages_loaded' => $selectedDiscussionId === 'broadcast' || $request->wantsJson() || $request->boolean('json'),
            'messages' => $broadcastMessages,
        ]);

        // B-bis. Canal direct Enseignant <-> Direction (pour un Enseignant connecté)
        if ($isTeacher) {
            $dirMsgsQuery = (clone $query)->where('is_broadcast', false)->whereNull('guardian_id');
            $lastDirMsg = (clone $dirMsgsQuery)->first();
            $dirUnread = (int) (clone $dirMsgsQuery)->reorder()->where('is_from_school', true)->where('is_read', false)->count();
            $isDirActive = ($selectedDiscussionId === 'direction') || $request->wantsJson() || $request->boolean('json');
            $dirMessages = $isDirActive ? $this->loadMessagesForConversation($query, 'direction', false) : collect();
            $lastDirIsMine = $lastDirMsg ? ! $lastDirMsg->is_from_school : false;

            $discussions->push([
                'id' => 'direction',
                'type' => 'direct',
                'contact_role' => 'school',
                'title' => 'Direction & Administration',
                'subtitle' => 'Signalements d\'indiscipline & échanges officiels avec l\'école',
                'phone' => null,
                'email' => null,
                'relationship' => 'Administration CSP Les Rois du Sahel',
                'students_list' => [],
                'avatar_text' => '🏛️',
                'avatar_bg' => 'from-purple-950 to-indigo-950 text-amber-300 font-black',
                'avatar_ring' => 'ring-2 ring-amber-400/50',
                'latest_message_text' => $lastDirMsg?->body ?? 'Écrivez ici à la Direction ou consultez le suivi de vos signalements.',
                'latest_message_sender' => $lastDirMsg ? ($lastDirIsMine ? 'Vous' : 'Administration') : 'Direction',
                'latest_message_time' => $this->formatWhatsAppListTime($lastDirMsg?->created_at),
                'latest_message_timestamp' => $lastDirMsg?->created_at?->timestamp ?? now()->subYears(4)->timestamp,
                'latest_message_is_mine' => $lastDirIsMine,
                'latest_message_is_read' => (bool) ($lastDirMsg?->is_read ?? false),
                'unread_count' => $dirUnread,
                'is_pinned' => false,
                'guardian_id' => null,
                'recipient_user_id' => null,
                'student_id' => null,
                'default_subject' => 'Message à la Direction',
                'messages_loaded' => $isDirActive,
                'messages' => $dirMessages,
            ]);
        }

        // B-ter. Discussions directes avec les Enseignants (pour Admin)
        if ($isAdmin) {
            foreach ($teachersByUserId as $uid => $tModel) {
                $discId = 'teacher_'.$uid;
                $summary = $teacherUserSummaries->get($uid);
                /** @var SchoolMessage|null $lastMsg */
                $lastMsg = $latestMessagesByTeacherUser->get($uid);
                $unreadCount = (int) ($summary?->unread_count ?? 0);

                $isThisActive = ($selectedDiscussionId === $discId) || $request->wantsJson() || $request->boolean('json');
                $tMessages = $isThisActive
                    ? $this->loadMessagesForConversation($query, $discId, true)
                    : collect();

                $tName = $tModel->user?->name ?? 'Enseignant';
                $lastMsgIsMine = $lastMsg ? (bool) $lastMsg->is_from_school : false;

                $discussions->push([
                    'id' => $discId,
                    'type' => 'direct',
                    'contact_role' => 'teacher',
                    'title' => $tName,
                    'subtitle' => '👨‍🏫 Enseignant'.($tModel->speciality ? ' · '.$tModel->speciality : ''),
                    'phone' => $tModel->phone ?? null,
                    'email' => $tModel->user?->email,
                    'relationship' => 'Corps Professoral',
                    'students_list' => [],
                    'avatar_text' => '👨‍🏫',
                    'avatar_bg' => 'from-amber-500 to-amber-600 text-purple-950 font-black',
                    'avatar_ring' => 'ring-2 ring-amber-400/50',
                    'latest_message_text' => $lastMsg?->body ?? 'Cliquez pour écrire à cet enseignant...',
                    'latest_message_sender' => $lastMsg ? ($lastMsgIsMine ? 'Vous' : $tName) : 'Enseignant',
                    'latest_message_time' => $this->formatWhatsAppListTime($lastMsg?->created_at),
                    'latest_message_timestamp' => $lastMsg?->created_at?->timestamp ?? now()->subYears(5)->timestamp,
                    'latest_message_is_mine' => $lastMsgIsMine,
                    'latest_message_is_read' => (bool) ($lastMsg?->is_read ?? false),
                    'unread_count' => $unreadCount,
                    'is_pinned' => false,
                    'guardian_id' => null,
                    'recipient_user_id' => $uid,
                    'student_id' => $lastMsg?->student_id,
                    'default_subject' => $lastMsg ? ($lastMsg->subject ? "Re: {$lastMsg->subject}" : 'Message direction') : 'Message direction',
                    'messages_loaded' => $isThisActive,
                    'messages' => $tMessages,
                ]);
            }
        }

        // B. Discussions individuelles des parents
        foreach ($guardiansList as $g) {
            $discId = 'guardian_'.$g->id;
            $summary = $guardianSummaries->get($g->id);
            /** @var SchoolMessage|null $lastMsg */
            $lastMsg = $latestMessagesByGuardian->get($g->id);
            $unreadCount = (int) ($summary?->unread_count ?? 0);

            $isThisActive = ($selectedDiscussionId === $discId) || $request->wantsJson() || $request->boolean('json');
            $gMessages = $isThisActive
                ? $this->loadMessagesForConversation($query, $discId, $isAdmin)
                : collect();

            $studentsList = $g->students->map(function ($st) {
                $cls = $st->enrollments->last()?->schoolClass?->name;

                return [
                    'id' => $st->id,
                    'name' => trim($st->first_name.' '.$st->last_name),
                    'first_name' => $st->first_name,
                    'matricule' => $st->matricule,
                    'class_name' => $cls ?? 'Classe non assignée',
                ];
            })->values()->all();

            $studentsNames = collect($studentsList)->map(fn ($s) => "{$s['first_name']} ({$s['class_name']})")->join(', ');

            $contactTitle = ! $isAdmin && $guardian
                ? 'Direction & Administration (CSP Les Rois du Sahel)'
                : trim("{$g->first_name} {$g->last_name}");

            $contactSubtitle = ! $isAdmin && $guardian
                ? 'Cahier de liaison & échanges officiels avec l\'établissement'
                : ($studentsNames ? "Parent de : {$studentsNames}" : 'Parent d\'élève');

            $lastMsgIsMine = $lastMsg
                ? (($isAdmin && $lastMsg->is_from_school) || (! $isAdmin && ! $lastMsg->is_from_school))
                : false;

            $discussions->push([
                'id' => $discId,
                'type' => 'direct',
                'contact_role' => 'parent',
                'title' => $contactTitle,
                'subtitle' => $contactSubtitle,
                'phone' => $g->phone_primary ?? $g->phone_secondary,
                'email' => $g->email,
                'relationship' => $g->relationship ?? 'Tuteur légal',
                'students_list' => $studentsList,
                'avatar_text' => strtoupper(substr((string) $g->first_name, 0, 1).substr((string) $g->last_name, 0, 1)) ?: 'PA',
                'avatar_bg' => 'from-purple-950 to-indigo-950 text-amber-300 font-black',
                'avatar_ring' => 'ring-2 ring-purple-600/40',
                'latest_message_text' => $lastMsg?->body ?? 'Cliquez pour démarrer la discussion...',
                'latest_message_sender' => $lastMsg ? ($lastMsgIsMine ? 'Vous' : $g->first_name) : 'Nouveau',
                'latest_message_time' => $this->formatWhatsAppListTime($lastMsg?->created_at),
                'latest_message_timestamp' => $lastMsg?->created_at?->timestamp ?? now()->subYears(5)->timestamp,
                'latest_message_is_mine' => $lastMsgIsMine,
                'latest_message_is_read' => (bool) ($lastMsg?->is_read ?? false),
                'unread_count' => $unreadCount,
                'is_pinned' => false,
                'guardian_id' => $g->id,
                'student_id' => $g->students->first()?->id,
                'default_subject' => $lastMsg ? ($lastMsg->subject ? "Re: {$lastMsg->subject}" : 'Message direct') : 'Message direct',
                'messages_loaded' => $isThisActive,
                'messages' => $gMessages,
            ]);
        }

        // Tri des discussions par date du dernier message
        $broadcastItem = $discussions->firstWhere('id', 'broadcast');
        $sortedDirectDiscussions = $discussions->filter(fn ($d) => $d['id'] !== 'broadcast')
            ->sortByDesc('latest_message_timestamp')
            ->values();

        $discussions = collect([$broadcastItem])->filter()->merge($sortedDirectDiscussions)->values();

        if (! $discussions->contains('id', $selectedDiscussionId)) {
            $selectedDiscussionId = $discussions->first()['id'] ?? 'broadcast';
        }

        $activeDiscussion = $discussions->firstWhere('id', $selectedDiscussionId) ?? $discussions->first();

        $stats = [
            'total' => $discussions->count(),
            'unread' => (int) $discussions->sum('unread_count'),
            'broadcasts' => 1,
            'from_parents' => $sortedDirectDiscussions->count(),
        ];

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json([
                'success' => true,
                'stats' => $stats,
                'discussions' => $discussions,
                'selected_discussion_id' => $selectedDiscussionId,
            ]);
        }

        $classes = SchoolClass::select('id', 'name')->orderBy('name')->get();

        // Annuaire allégé des parents (limité et sans relations lourdes inutiles au premier rendu)
        $guardians = $isAdmin
            ? Guardian::with('students:id,first_name,last_name,matricule')
                ->select('id', 'first_name', 'last_name', 'phone_primary', 'email', 'relationship')
                ->orderBy('last_name')
                ->limit(150)
                ->get()
            : collect();

        $guardiansDirectory = $guardians->map(function (Guardian $g) {
            $studentsNames = $g->students->pluck('first_name')->join(', ');

            return [
                'id' => $g->id,
                'discussion_id' => 'guardian_'.$g->id,
                'contact_role' => 'parent',
                'title' => trim("{$g->first_name} {$g->last_name}"),
                'subtitle' => $studentsNames ? "Parent de : {$studentsNames}" : 'Parent d\'élève',
                'phone' => $g->phone_primary,
                'email' => $g->email,
                'relationship' => $g->relationship ?? 'Tuteur légal',
                'avatar_text' => strtoupper(substr((string) $g->first_name, 0, 1).substr((string) $g->last_name, 0, 1)) ?: 'PA',
                'student_id' => $g->students->first()?->id,
                'recipient_user_id' => null,
                'students_list' => $g->students->map(fn ($st) => [
                    'id' => $st->id,
                    'name' => trim($st->first_name.' '.$st->last_name),
                    'first_name' => $st->first_name,
                    'matricule' => $st->matricule,
                    'class_name' => 'Élève inscrit',
                ])->values()->all(),
            ];
        });

        if ($isAdmin) {
            $teachersDir = Teacher::with('user')->whereNotNull('user_id')->get()->map(function (Teacher $t) {
                return [
                    'id' => 't_'.$t->user_id,
                    'discussion_id' => 'teacher_'.$t->user_id,
                    'contact_role' => 'teacher',
                    'title' => $t->user?->name ?? 'Enseignant',
                    'subtitle' => '👨‍🏫 Enseignant'.($t->speciality ? ' · '.$t->speciality : ''),
                    'phone' => $t->phone,
                    'email' => $t->user?->email,
                    'relationship' => 'Corps Professoral',
                    'avatar_text' => '👨‍🏫',
                    'student_id' => null,
                    'recipient_user_id' => $t->user_id,
                    'students_list' => [],
                ];
            });
            $guardiansDirectory = $guardiansDirectory->concat($teachersDir);
        }

        $guardiansDirectory = $guardiansDirectory->values();

        return view('messages.index', compact(
            'discussions',
            'activeDiscussion',
            'selectedDiscussionId',
            'classes',
            'guardians',
            'guardiansDirectory',
            'guardian',
            'isAdmin',
            'isTeacher',
            'stats'
        ));
    }

    /**
     * Envoi d'un message individuel (École -> Parent ou Parent -> École) en AJAX (WhatsApp Web) ou POST classique.
     */
    public function store(Request $request, InternalMessagingService $messaging): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'guardian_id' => 'nullable|exists:guardians,id',
            'recipient_id' => 'nullable|exists:users,id',
            'student_id' => 'nullable|exists:students,id',
            'category' => 'nullable|string|max:40',
            'subject' => 'nullable|string|max:191',
            'body' => 'required|string|max:3000',
            'conversation' => 'nullable|string',
        ]);

        $user = $request->user();
        $isAdmin = $user->hasRole($this->adminRoles);
        $guardian = Guardian::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        $isFromSchool = $isAdmin && ! $guardian;
        $targetGuardianId = $isAdmin ? ($validated['guardian_id'] ?? null) : $guardian?->id;
        $targetRecipientId = null;

        if ($isAdmin && ! $targetGuardianId) {
            if (! empty($validated['recipient_id'])) {
                $targetRecipientId = (int) $validated['recipient_id'];
            } elseif (! empty($validated['conversation']) && str_starts_with((string) $validated['conversation'], 'teacher_')) {
                $targetRecipientId = (int) str_replace('teacher_', '', (string) $validated['conversation']);
            }
        }

        if ($isAdmin && ! $targetGuardianId && ($validated['conversation'] ?? '') === 'broadcast') {
            $subject = trim((string) ($validated['subject'] ?? '')) ?: 'Communiqué officiel de la Direction';
            $count = $messaging->broadcastAnnouncement(
                title: $subject,
                content: $validated['body'],
                category: $validated['category'] ?? 'ANNONCE',
                target: 'all',
                senderId: $user->id
            );

            $latestBroadcastMsg = SchoolMessage::with(['sender'])
                ->where('is_broadcast', true)
                ->where('sender_id', $user->id)
                ->latest()
                ->first();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'status' => "Annonce diffusée avec succès à {$count} parent(s).",
                    'discussion_id' => 'broadcast',
                    'message' => $latestBroadcastMsg
                        ? $this->transformMessage($latestBroadcastMsg, $isAdmin, $count, 0)
                        : null,
                ]);
            }

            return redirect()->route('messages.index', ['conversation' => 'broadcast'])
                ->with('status', "Annonce diffusée avec succès à {$count} parent(s).");
        }

        $targetGuardian = $targetGuardianId ? Guardian::with('students')->find($targetGuardianId) : null;
        $subject = trim((string) ($validated['subject'] ?? '')) ?: 'Message direct';

        $msg = SchoolMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => $targetRecipientId ?: ($isFromSchool ? $targetGuardian?->user_id : null),
            'guardian_id' => $targetGuardianId,
            'student_id' => $validated['student_id'] ?? $targetGuardian?->students->first()?->id,
            'category' => strtoupper($validated['category'] ?? 'MESSAGE'),
            'subject' => $subject,
            'body' => $validated['body'],
            'is_from_school' => $isFromSchool,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
        ]);

        if ($targetGuardianId) {
            SchoolMessage::where('guardian_id', $targetGuardianId)
                ->where('is_broadcast', false)
                ->where('is_from_school', ! $isFromSchool)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        } elseif ($isAdmin && $targetRecipientId) {
            SchoolMessage::whereNull('guardian_id')
                ->where('is_broadcast', false)
                ->where('sender_id', $targetRecipientId)
                ->where('is_from_school', false)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        $msg->load(['guardian', 'student', 'sender']);
        $conversationParam = $request->input('conversation')
            ?: ($targetGuardianId ? "guardian_{$targetGuardianId}" : ($targetRecipientId ? "teacher_{$targetRecipientId}" : ($isFromSchool ? 'broadcast' : 'direction')));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => 'Message envoyé.',
                'discussion_id' => $conversationParam,
                'message' => $this->transformMessage($msg, $isAdmin),
            ]);
        }

        return redirect()->route('messages.index', ['conversation' => $conversationParam])
            ->with('status', 'Message envoyé avec succès.');
    }

    /**
     * Diffusion d'une annonce officielle ciblée (par cycle, par classe ou globale).
     */
    public function broadcast(Request $request, InternalMessagingService $messaging): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:3000',
            'category' => 'nullable|string|in:ANNONCE,REUNION,EXAMEN,CONVOCATION,SCOLARITE',
            'target' => 'required|in:all,maternelle,primaire,college,lycee,class',
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $user = $request->user();
        $isAdmin = $user->hasRole($this->adminRoles);

        $count = $messaging->broadcastAnnouncement(
            title: $validated['title'],
            content: $validated['content'],
            category: $validated['category'] ?? 'ANNONCE',
            target: $validated['target'],
            classId: $validated['class_id'] ?? null,
            senderId: $user->id
        );

        $latestBroadcastMsg = SchoolMessage::with(['sender'])
            ->where('is_broadcast', true)
            ->where('sender_id', $user->id)
            ->latest()
            ->first();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => "Annonce diffusée avec succès à {$count} parent(s) destinataire(s).",
                'discussion_id' => 'broadcast',
                'message' => $latestBroadcastMsg
                    ? $this->transformMessage($latestBroadcastMsg, $isAdmin, $count, 0)
                    : null,
            ]);
        }

        return back()->with('status', "Annonce diffusée avec succès à {$count} parent(s) destinataire(s).");
    }

    /**
     * Marque automatiquement tous les messages entrants d'une conversation comme lus (façon WhatsApp Web).
     */
    public function markConversationRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversation' => 'required|string',
        ]);

        $user = $request->user();
        $isAdmin = $user->hasRole($this->adminRoles);
        $conversationId = $validated['conversation'];

        if ($conversationId === 'broadcast') {
            if (! $isAdmin) {
                $guardian = Guardian::where('user_id', $user->id)
                    ->orWhere('email', $user->email)
                    ->first();

                $q = SchoolMessage::where('is_broadcast', true)
                    ->where('is_from_school', true)
                    ->where('is_read', false);

                if ($guardian) {
                    $q->where('guardian_id', $guardian->id);
                } else {
                    $q->where('recipient_id', $user->id);
                }

                $q->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
            }
        } elseif (str_starts_with($conversationId, 'guardian_')) {
            $guardianId = (int) str_replace('guardian_', '', $conversationId);
            if ($guardianId > 0) {
                SchoolMessage::where('guardian_id', $guardianId)
                    ->where('is_broadcast', false)
                    ->where('is_from_school', ! $isAdmin)
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
            }
        } elseif (str_starts_with($conversationId, 'teacher_') && $isAdmin) {
            $teacherUserId = (int) str_replace('teacher_', '', $conversationId);
            if ($teacherUserId > 0) {
                SchoolMessage::whereNull('guardian_id')
                    ->where('is_broadcast', false)
                    ->where('sender_id', $teacherUserId)
                    ->where('is_from_school', false)
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
            }
        } elseif ($conversationId === 'direction' && ! $isAdmin) {
            SchoolMessage::whereNull('guardian_id')
                ->where('is_broadcast', false)
                ->where('recipient_id', $user->id)
                ->where('is_from_school', true)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return response()->json([
            'success' => true,
            'conversation' => $conversationId,
        ]);
    }

    /**
     * Marquer un message individuel comme lu.
     */
    public function markRead(SchoolMessage $message): RedirectResponse|JsonResponse
    {
        if (! $message->is_read) {
            $message->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Message marqué comme lu.');
    }
}
