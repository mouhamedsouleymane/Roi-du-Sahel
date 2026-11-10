{{-- Mobile Sidebar - navigation drawer for small screens --}}

{{-- Header --}}
<div class="px-4 py-4 bg-purple-950/90 border-b border-purple-800/50 flex items-center justify-between flex-shrink-0">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0" @click="sidebarOpen = false">
        <div class="w-10 h-10 rounded-full overflow-hidden bg-white shadow-md ring-2 ring-amber-400/60 flex-shrink-0">
            <img src="{{ asset('images/logo_roi.jpeg') }}" alt="Logo CSP Les Rois du Sahel"
                class="w-full h-full object-cover">
        </div>
        <div class="truncate">
            <h1 class="font-extrabold text-base tracking-wide text-white leading-tight truncate">ROIS DU SAHEL</h1>
            <span class="text-[10px] text-amber-400 font-extrabold tracking-widest uppercase block truncate">Complexe Scolaire Privé</span>
        </div>
    </a>
    {{-- Close Button --}}
    <button @click="sidebarOpen = false"
        class="p-2 rounded-xl bg-purple-900/80 hover:bg-amber-400 hover:text-purple-950 text-amber-300 transition flex-shrink-0">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

{{-- Motto --}}
<div class="mx-4 mt-3 px-2.5 py-1 rounded-lg bg-amber-400/10 border border-amber-400/30 text-center flex-shrink-0">
    <span class="text-[9px] font-extrabold tracking-widest text-amber-300 uppercase">
        DISCIPLINE • TRAVAIL • SUCCÈS
    </span>
</div>

{{-- Navigation --}}
<nav class="p-3 space-y-4 text-xs font-semibold overflow-y-auto flex-1 pb-8" @click="sidebarOpen = false">

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PORTAIL PARENT (MOBILE)                                            --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @if (Auth::user()->hasRole('Parent'))
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Portail Parental
            </div>
            <div class="space-y-1">
                <a href="{{ route('portal.parent') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('portal.parent') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🏠</span>
                    <span class="truncate">Mon Espace Parent</span>
                </a>
                <a href="{{ route('messages.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💬</span>
                    <span class="truncate">Messagerie</span>
                </a>
                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👤</span>
                    <span class="truncate">Mon Profil</span>
                </a>
            </div>
        </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PORTAIL ÉLÈVE (MOBILE)                                             --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @elseif (Auth::user()->hasRole('Élève'))
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Portail Élève
            </div>
            <div class="space-y-1">
                <a href="{{ route('portal.student') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('portal.student') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🏠</span>
                    <span class="truncate">Mon Espace Élève</span>
                </a>
                <a href="{{ route('messages.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💬</span>
                    <span class="truncate">Messagerie</span>
                </a>
                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👤</span>
                    <span class="truncate">Mon Profil</span>
                </a>
            </div>
        </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PORTAIL ENSEIGNANT (MOBILE)                                        --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @elseif (Auth::user()->hasRole('Enseignant'))
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Portail Enseignant
            </div>
            <div class="space-y-1">
                <a href="{{ route('portal.teacher') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('portal.teacher') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👨‍🏫</span>
                    <span class="truncate">Mon Espace Enseignant</span>
                </a>
                <a href="{{ route('attendances.create') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('attendances.create') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📋</span>
                    <span class="truncate">Faire l'appel</span>
                </a>
                <a href="{{ route('evaluations.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('evaluations.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📝</span>
                    <span class="truncate">Notes & Évaluations</span>
                </a>
                <a href="{{ route('schedules.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('schedules.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📅</span>
                    <span class="truncate">Emploi du temps</span>
                </a>
                <a href="{{ route('messages.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💬</span>
                    <span class="truncate">Messagerie</span>
                </a>
                <a href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👤</span>
                    <span class="truncate">Mon Profil</span>
                </a>
            </div>
        </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- STAFF & ADMINISTRATION (MOBILE)                                    --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @else

        {{-- Vue d'ensemble --}}
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Vue d'ensemble
            </div>
            <div class="space-y-1">
                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📊</span>
                    <span class="truncate">Tableau de Bord</span>
                </a>
                @can('view-stats')
                <a href="{{ route('stats.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('stats.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📈</span>
                    <span class="truncate">Statistiques</span>
                </a>
                @endcan
            </div>
        </div>

        {{-- Structure Scolaire --}}
        @canany(['view-academic-years', 'view-cycles-levels', 'view-classes', 'view-subjects'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Structure Scolaire
            </div>
            <div class="space-y-1">
                @can('view-academic-years')
                <a href="{{ route('academic-years.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('academic-years.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📅</span>
                    <span class="truncate">Années Scolaires</span>
                </a>
                @endcan
                @can('view-cycles-levels')
                <a href="{{ route('cycles.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('cycles.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🏫</span>
                    <span class="truncate">Cycles & Niveaux</span>
                </a>
                @endcan
                @can('view-classes')
                <a href="{{ route('classes.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('classes.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🚪</span>
                    <span class="truncate">Classes</span>
                </a>
                @endcan
                @can('view-subjects')
                <a href="{{ route('subjects.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('subjects.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📚</span>
                    <span class="truncate">Matières</span>
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        {{-- Élèves & Acteurs --}}
        @canany(['view-students', 'view-enrollments', 'view-pre-enrollments', 'view-guardians', 'view-teachers'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Élèves & Acteurs
            </div>
            <div class="space-y-1">
                @can('view-students')
                <a href="{{ route('students.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('students.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🎓</span>
                    <span class="truncate">Élèves</span>
                </a>
                @endcan
                @can('view-enrollments')
                <a href="{{ route('enrollments.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('enrollments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📋</span>
                    <span class="truncate">Inscriptions</span>
                </a>
                @endcan
                @can('view-pre-enrollments')
                <a href="{{ route('pre-enrollments.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('pre-enrollments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🌐</span>
                    <span class="truncate">Pré-inscriptions Web</span>
                </a>
                @endcan
                @can('view-guardians')
                <a href="{{ route('guardians.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('guardians.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👨‍👩‍👧</span>
                    <span class="truncate">Parents & Tuteurs</span>
                </a>
                @endcan
                @can('view-teachers')
                <a href="{{ route('teachers.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('teachers.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👨‍🏫</span>
                    <span class="truncate">Enseignants</span>
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        {{-- Pédagogie & Résultats --}}
        @canany(['view-assignments', 'view-schedules', 'view-evaluations', 'view-report-cards', 'view-attendances'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Pédagogie & Résultats
            </div>
            <div class="space-y-1">
                @can('view-assignments')
                <a href="{{ route('assignments.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('assignments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🔗</span>
                    <span class="truncate">Affectations Cours</span>
                </a>
                @endcan
                @can('view-schedules')
                <a href="{{ route('schedules.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('schedules.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">⏱️</span>
                    <span class="truncate">Emploi du Temps</span>
                </a>
                @endcan
                @can('view-evaluations')
                <a href="{{ route('evaluations.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('evaluations.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📝</span>
                    <span class="truncate">Évaluations & Notes</span>
                </a>
                @endcan
                @can('view-report-cards')
                <a href="{{ route('report-cards.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('report-cards.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">📄</span>
                    <span class="truncate">Bulletins de Notes</span>
                </a>
                @endcan
                @can('view-attendances')
                <a href="{{ route('attendances.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('attendances.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">✔️</span>
                    <span class="truncate">Présences & Absences</span>
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        {{-- Comptabilité --}}
        @canany(['view-invoices', 'view-payments', 'view-expenses', 'view-fee-settings'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Comptabilité
            </div>
            <div class="space-y-1">
                @canany(['view-invoices', 'view-payments'])
                <a href="{{ route('invoices.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('invoices.*') || request()->routeIs('payments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💳</span>
                    <span class="truncate">Factures & Paiements</span>
                </a>
                @endcanany
                @canany(['view-expenses', 'view-expense-categories'])
                <a href="{{ route('expenses.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('expenses.*') || request()->routeIs('expense-categories.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💸</span>
                    <span class="truncate">Dépenses & Sorties</span>
                </a>
                @endcanany
            </div>
        </div>
        @endcanany

        {{-- Communication --}}
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Communication
            </div>
            <div class="space-y-1">
                <a href="{{ route('messages.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">💬</span>
                    <span class="truncate">Messagerie & Annonces</span>
                </a>
            </div>
        </div>

        {{-- Portails Spécifiques (Admins) --}}
        @canany(['view-users', 'view-roles'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Portails Spécifiques
            </div>
            <div class="space-y-1">
                <a href="{{ route('portal.parent') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('portal.parent') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👨‍👩‍👧‍👦</span>
                    <span class="truncate">Espace Parent</span>
                </a>
                <a href="{{ route('portal.student') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('portal.student') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🎓</span>
                    <span class="truncate">Espace Élève</span>
                </a>
            </div>
        </div>
        @endcanany

        {{-- Administration Système --}}
        @canany(['view-users', 'view-roles', 'manage-settings', 'edit-settings', 'view-settings'])
        <div>
            <div class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                Administration
            </div>
            <div class="space-y-1">
                @can('view-users')
                <a href="{{ route('users.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">👥</span>
                    <span class="truncate">Utilisateurs</span>
                </a>
                @endcan
                @can('view-roles')
                <a href="{{ route('roles.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('roles.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">🛡️</span>
                    <span class="truncate">Rôles & Habilitations</span>
                </a>
                @endcan
                @canany(['manage-settings', 'edit-settings', 'view-settings'])
                <a href="{{ route('settings.index') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('settings.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                    <span class="text-lg">⚙️</span>
                    <span class="truncate">Paramètres</span>
                </a>
                @endcanany
            </div>
        </div>
        @endcanany

    @endif

</nav>
