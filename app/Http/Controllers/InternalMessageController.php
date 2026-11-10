<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Services\InternalMessagingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Affiche la boîte de messagerie interne avec contrôle strict de confidentialité.
     * Seul le ou les destinataires finaux peuvent voir les messages qui les concernent.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->hasRole($this->adminRoles);

        $guardian = Guardian::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        $query = SchoolMessage::with(['guardian', 'student', 'sender', 'schoolClass'])
            ->latest();

        // ── 1. CONTRÔLE D'ACCÈS ET CLOISONNEMENT STRICT (DESTINATAIRES FINAUX) ──
        if ($user->hasRole('Parent') || ($guardian && ! $isAdmin)) {
            // Un parent ne peut voir STRICTEMENT que les messages adressés à son foyer
            $query->where(function ($q) use ($guardian, $user) {
                if ($guardian) {
                    $q->where('guardian_id', $guardian->id);
                }
                $q->orWhere('recipient_id', $user->id)
                    ->orWhere('sender_id', $user->id);
            });
        } elseif ($user->hasRole('Élève') || $user->student) {
            // Un élève ne peut voir STRICTEMENT que ses propres messages reçus (ET JAMAIS les notifications d'absence/retard destinées aux parents)
            $query->where('recipient_id', $user->id)
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        } elseif ($user->hasRole('Enseignant') || ($user->teacher && ! $isAdmin)) {
            // Un enseignant ne voit que les messages qu'il a émis ou reçus directement (hors alertes d'absences officielles)
            $query->where(function ($q) use ($user) {
                $q->where('recipient_id', $user->id)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('sender_id', $user->id)
                            ->where('is_automated', false);
                    });
            })
                ->whereNotIn('category', ['ABSENCE', 'RETARD']);
        } else {
            // ── 2. FILTRES MULTI-CRITÈRES POUR L'ADMINISTRATION ──
            if ($request->filled('category')) {
                $query->where('category', strtoupper((string) $request->query('category')));
            }
            if ($request->filled('guardian_id')) {
                $query->where('guardian_id', (int) $request->query('guardian_id'));
            }
            if ($request->filled('class_id')) {
                $query->where('class_id', (int) $request->query('class_id'));
            }
            if ($request->filled('origin')) {
                if ($request->query('origin') === 'school') {
                    $query->where('is_from_school', true);
                } elseif ($request->query('origin') === 'parent') {
                    $query->where('is_from_school', false);
                }
            }
            if ($request->filled('status')) {
                if ($request->query('status') === 'unread') {
                    $query->where('is_read', false);
                } elseif ($request->query('status') === 'read') {
                    $query->where('is_read', true);
                }
            }
            if ($request->filled('search')) {
                $search = trim((string) $request->query('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%")
                        ->orWhereHas('guardian', fn ($gq) => $gq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                        ->orWhereHas('student', fn ($sq) => $sq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
                });
            }
        }

        // Statistiques globales pour l'en-tête du tableau de bord (en 1 seule requête SQL)
        $statsRaw = (clone $query)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
                SUM(CASE WHEN is_broadcast = 1 THEN 1 ELSE 0 END) as broadcasts,
                SUM(CASE WHEN is_from_school = 0 THEN 1 ELSE 0 END) as from_parents
            ')
            ->first();

        $stats = [
            'total' => (int) ($statsRaw?->total ?? 0),
            'unread' => (int) ($statsRaw?->unread ?? 0),
            'broadcasts' => (int) ($statsRaw?->broadcasts ?? 0),
            'from_parents' => (int) ($statsRaw?->from_parents ?? 0),
        ];

        // Helper pour formater l'heure façon WhatsApp Web (ex: 14:27, Hier, Lundi, 28/10/2026)
        $formatWhatsAppTime = function (?Carbon $date): string {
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
        };

        // ── 3. PRÉPARATION DES DISCUSSIONS STYLE WHATSAPP WEB ───────────────
        $discussions = collect();

        // A. Canal d'annonces officielles (Toute l'école / Circulaires)
        $broadcastMessages = (clone $query)->where(function ($q) {
            $q->where('is_broadcast', true)->orWhereNotNull('class_id');
        })->latest()->get();

        $latestBroadcast = $broadcastMessages->first();
        $broadcastUnread = $broadcastMessages->where('is_read', false)->count();

        $discussions->push([
            'id' => 'broadcast',
            'type' => 'broadcast',
            'title' => 'COMMUNICATION OFFICIELLE CSP',
            'subtitle' => 'Direction, DGA, Censeur, Parents d\'Élèves',
            'avatar_text' => '📢',
            'avatar_bg' => 'from-amber-400 to-amber-500 text-purple-950 font-black',
            'avatar_ring' => 'ring-2 ring-amber-400/60',
            'latest_message_text' => $latestBroadcast?->body ?? 'Bienvenue sur le canal d\'annonces officielles du CSP Les Rois du Sahel.',
            'latest_message_sender' => $latestBroadcast?->sender?->name ?? 'Direction',
            'latest_message_time' => $formatWhatsAppTime($latestBroadcast?->created_at),
            'latest_message_timestamp' => $latestBroadcast?->created_at ?? now()->subYears(10),
            'unread_count' => $broadcastUnread,
            'is_pinned' => true,
            'guardian_id' => null,
            'student_id' => null,
            'default_subject' => 'Annonce officielle',
            'messages' => $broadcastMessages->reverse()->values(),
        ]);

        // B. Discussions individuelles directes avec les parents / foyers
        $directQuery = (clone $query)->where('is_broadcast', false)->whereNull('class_id');
        $guardianIdsWithMessages = (clone $directQuery)->whereNotNull('guardian_id')->pluck('guardian_id')->unique()->filter()->values();

        $selectedDiscussionId = $request->query('conversation');
        $selectedGuardianId = null;
        if ($selectedDiscussionId && str_starts_with($selectedDiscussionId, 'guardian_')) {
            $selectedGuardianId = (int) str_replace('guardian_', '', $selectedDiscussionId);
        }

        // Récupérer les tuteurs avec leurs élèves
        $guardiansQuery = Guardian::with(['students.enrollments.schoolClass', 'user']);

        if (! $isAdmin && $guardian) {
            // Pour un parent : uniquement sa propre discussion avec l'école
            $guardiansList = $guardiansQuery->where('id', $guardian->id)->get();
        } elseif ($isAdmin) {
            // Pour l'administration : UNIQUEMENT les tuteurs ayant de vraies discussions (+ celui sélectionné si nouveau)
            $targetIds = $guardianIdsWithMessages;
            if ($selectedGuardianId && ! $targetIds->contains($selectedGuardianId)) {
                $targetIds = $targetIds->push($selectedGuardianId);
            }
            $guardiansList = $guardiansQuery->whereIn('id', $targetIds)->get();
        } else {
            // Profils tiers (enseignants, élèves) : aucune discussion avec les tuteurs
            $guardiansList = collect();
        }

        // Charger tous les messages directs en une SEULE requête groupée (évite les requêtes N+1 en boucle)
        $directMessagesGrouped = (clone $directQuery)
            ->whereIn('guardian_id', $guardiansList->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('guardian_id');

        foreach ($guardiansList as $g) {
            $gMessages = $directMessagesGrouped->get($g->id, collect());
            $lastMsg = $gMessages->first();
            $unreadCount = $gMessages->where('is_read', false)->where('is_from_school', false)->count();

            $studentsNames = $g->students->map(function ($st) {
                $cls = $st->enrollments->last()?->schoolClass?->name;

                return $cls ? "{$st->first_name} ({$cls})" : $st->first_name;
            })->join(', ');

            $contactTitle = ! $isAdmin && $guardian
                ? 'Direction & Administration (CSP Les Rois du Sahel)'
                : "{$g->first_name} {$g->last_name}";

            $contactSubtitle = ! $isAdmin && $guardian
                ? 'Cahier de liaison & échanges administratifs confidentiels'
                : ($studentsNames ? "Parent de : {$studentsNames}" : 'Parent d\'élève');

            $discussions->push([
                'id' => 'guardian_'.$g->id,
                'type' => 'direct',
                'title' => $contactTitle,
                'subtitle' => $contactSubtitle,
                'phone' => $g->phone_primary ?? $g->phone_secondary ?? $g->user?->phone,
                'avatar_text' => strtoupper(substr((string) $g->first_name, 0, 1).substr((string) $g->last_name, 0, 1)) ?: 'PA',
                'avatar_bg' => 'from-purple-950 to-indigo-950 text-amber-300 font-black',
                'avatar_ring' => 'ring-2 ring-purple-600/40',
                'latest_message_text' => $lastMsg?->body ?? 'Nouvelle discussion...',
                'latest_message_sender' => $lastMsg ? ($lastMsg->is_from_school ? 'Vous' : $g->first_name) : 'Nouveau',
                'latest_message_time' => $formatWhatsAppTime($lastMsg?->created_at),
                'latest_message_timestamp' => $lastMsg?->created_at ?? now()->subYears(5),
                'unread_count' => $unreadCount,
                'is_pinned' => false,
                'guardian_id' => $g->id,
                'student_id' => $g->students->first()?->id,
                'default_subject' => $lastMsg ? ($lastMsg->subject ? "Re: {$lastMsg->subject}" : 'Message direct') : 'Message direct',
                'messages' => $gMessages->reverse()->values(),
            ]);
        }

        // Tri des discussions par date du dernier message (les plus récentes en haut, comme sur WhatsApp)
        $broadcastItem = $discussions->firstWhere('id', 'broadcast');
        $sortedDirectDiscussions = $discussions->filter(fn ($d) => $d['id'] !== 'broadcast')
            ->sortByDesc('latest_message_timestamp')
            ->values();

        $discussions = collect([$broadcastItem])->filter()->merge($sortedDirectDiscussions);

        // Déterminer la discussion active
        if (! $selectedDiscussionId || ! $discussions->contains('id', $selectedDiscussionId)) {
            // Priorité : première discussion avec messages récents ou le canal d'annonces
            $firstWithMessages = $discussions->first(fn ($d) => count($d['messages']) > 0 && $d['id'] !== 'broadcast');
            $selectedDiscussionId = $firstWithMessages ? $firstWithMessages['id'] : ($discussions->first()['id'] ?? 'broadcast');
        }

        $activeDiscussion = $discussions->firstWhere('id', $selectedDiscussionId) ?? $discussions->first();

        $classes = SchoolClass::orderBy('name')->get();
        $guardians = Guardian::with('students')->orderBy('last_name')->get();

        return view('messages.index', compact(
            'discussions',
            'activeDiscussion',
            'selectedDiscussionId',
            'classes',
            'guardians',
            'guardian',
            'isAdmin',
            'stats'
        ));
    }

    /**
     * Envoi d'un message individuel ciblé (École -> Parent ou Parent -> École).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guardian_id' => 'nullable|exists:guardians,id',
            'student_id' => 'nullable|exists:students,id',
            'category' => 'nullable|string|max:40',
            'subject' => 'nullable|string|max:191',
            'body' => 'required|string|max:3000',
            'conversation' => 'nullable|string',
        ]);

        $user = $request->user();
        $guardian = Guardian::where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        $isFromSchool = ! $guardian || $user->hasRole($this->adminRoles);
        $targetGuardianId = $isFromSchool ? ($validated['guardian_id'] ?? null) : $guardian?->id;
        $targetGuardian = $targetGuardianId ? Guardian::find($targetGuardianId) : null;

        $subject = trim((string) ($validated['subject'] ?? '')) ?: 'Message direct';

        SchoolMessage::create([
            'sender_id' => $user->id,
            'recipient_id' => $isFromSchool ? $targetGuardian?->user_id : null,
            'guardian_id' => $targetGuardianId,
            'student_id' => $validated['student_id'] ?? $targetGuardian?->students()->first()?->id,
            'category' => strtoupper($validated['category'] ?? 'MESSAGE'),
            'subject' => $subject,
            'body' => $validated['body'],
            'is_from_school' => $isFromSchool,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
        ]);

        $conversationParam = $request->input('conversation') ?: ($targetGuardianId ? "guardian_{$targetGuardianId}" : 'broadcast');

        return redirect()->route('messages.index', ['conversation' => $conversationParam])
            ->with('status', 'Message envoyé avec succès.');
    }

    /**
     * Diffusion d'une annonce officielle ciblée (par cycle, par classe ou globale).
     */
    public function broadcast(Request $request, InternalMessagingService $messaging): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:3000',
            'category' => 'nullable|string|in:ANNONCE,REUNION,EXAMEN,CONVOCATION,SCOLARITE',
            'target' => 'required|in:all,maternelle,primaire,college,lycee,class',
            'class_id' => 'nullable|integer|exists:classes,id',
        ]);

        $count = $messaging->broadcastAnnouncement(
            title: $validated['title'],
            content: $validated['content'],
            category: $validated['category'] ?? 'ANNONCE',
            target: $validated['target'],
            classId: $validated['class_id'] ?? null,
            senderId: $request->user()->id
        );

        return back()->with('status', "Annonce diffusée avec succès à {$count} parent(s) destinataire(s).");
    }

    /**
     * Marquer un message comme lu depuis l'interface Web.
     */
    public function markRead(SchoolMessage $message): RedirectResponse
    {
        if (! $message->is_read) {
            $message->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return back()->with('status', 'Message marqué comme lu.');
    }
}
