<aside :class="sidebarCollapsed ? 'w-16' : 'w-64'"
    class="bg-gradient-to-b from-purple-950 via-purple-900 to-slate-950 text-slate-100 fixed inset-y-0 left-0 h-screen hidden md:flex md:flex-col justify-between border-r border-purple-800/40 shadow-2xl z-30 transition-all duration-300 ease-in-out">
    <div class="flex flex-col h-full overflow-hidden">

        <!-- Brand Header -->
        <div
            class="px-4 py-4 bg-purple-950/90 border-b border-purple-800/50 flex flex-col gap-2 flex-shrink-0 transition-all duration-300">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <div
                        class="w-10 h-10 rounded-full overflow-hidden bg-white shadow-md shadow-amber-500/20 ring-2 ring-amber-400/60 flex-shrink-0">
                        <img src="{{ asset('images/logo_roi.jpeg') }}" alt="Logo CSP Les Rois du Sahel"
                            class="w-full h-full object-cover">
                    </div>
                    <div x-show="!sidebarCollapsed" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="truncate">
                        <h1 class="font-extrabold text-base tracking-wide text-white leading-tight truncate">ROIS DU
                            SAHEL</h1>
                        <span
                            class="text-[10px] text-amber-400 font-extrabold tracking-widest uppercase block truncate">Complexe
                            Scolaire Privé</span>
                    </div>
                </a>

                <!-- Toggle Collapse -->
                <button @click="toggleCollapse()" :title="sidebarCollapsed ? 'Agrandir la barre latérale' : 'Réduire'"
                    class="p-2 rounded-xl bg-purple-900/80 hover:bg-amber-400 hover:text-purple-950 text-amber-300 transition duration-200 flex-shrink-0 shadow-md">
                    <svg class="w-4 h-4 transition-transform duration-300" :class="sidebarCollapsed ? 'rotate-180' : ''"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                </button>
            </div>

            <!-- Devise -->
            <div x-show="!sidebarCollapsed" x-transition
                class="mt-1 px-2.5 py-1 rounded-lg bg-amber-400/10 border border-amber-400/30 text-center">
                <span class="text-[9px] font-extrabold tracking-widest text-amber-300 uppercase">
                    DISCIPLINE • TRAVAIL • SUCCÈS
                </span>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="p-3 space-y-4 text-xs font-semibold overflow-y-auto flex-1 scrollbar-thin">

            {{-- ══════════════════════════════════════════════════════════════════ --}}
            {{-- PORTAIL PARENT : Vue simplifiée et sécurisée pour les tuteurs     --}}
            {{-- ══════════════════════════════════════════════════════════════════ --}}
            @if (Auth::user()->hasRole('Parent'))
                <div>
                    <div x-show="!sidebarCollapsed"
                        class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                        Portail Parental
                    </div>
                    <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                    <div class="space-y-1">
                        <a href="{{ route('portal.parent') }}" title="Mon Espace Parent"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('portal.parent') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">🏠</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Espace Parent</span>
                        </a>

                        <a href="{{ route('messages.index') }}" title="Messagerie"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">💬</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Messagerie</span>
                        </a>

                        <a href="{{ route('profile.edit') }}" title="Mon Compte & Sécurité"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">👤</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Profil</span>
                        </a>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════════════════════════ --}}
                {{-- PORTAIL ÉLÈVE : Vue simplifiée pour l'apprenant                   --}}
                {{-- ══════════════════════════════════════════════════════════════════ --}}
            @elseif (Auth::user()->hasRole('Élève'))
                <div>
                    <div x-show="!sidebarCollapsed"
                        class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                        Portail Élève
                    </div>
                    <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                    <div class="space-y-1">
                        <a href="{{ route('portal.student') }}" title="Mon Espace Élève"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('portal.student') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">🏠</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Espace Élève</span>
                        </a>

                        <a href="{{ route('messages.index') }}" title="Messagerie & Annonces"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">💬</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Messagerie</span>
                        </a>

                        <a href="{{ route('profile.edit') }}" title="Mon Profil"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">👤</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Profil</span>
                        </a>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════════════════════════ --}}
                {{-- PORTAIL ENSEIGNANT : Vue dédiée pour le corps professoral           --}}
                {{-- ══════════════════════════════════════════════════════════════════ --}}
            @elseif (Auth::user()->hasRole('Enseignant'))
                <div>
                    <div x-show="!sidebarCollapsed"
                        class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                        Portail Enseignant
                    </div>
                    <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                    <div class="space-y-1">
                        <a href="{{ route('portal.teacher') }}" title="Mon Espace Enseignant"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('portal.teacher') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">👨‍🏫</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Espace Enseignant</span>
                        </a>

                        <a href="{{ route('attendances.create') }}" title="Faire l'appel"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('attendances.create') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">📋</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Faire l'appel</span>
                        </a>

                        <a href="{{ route('evaluations.index') }}" title="Notes & Évaluations"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('evaluations.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">📝</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Notes & Évaluations</span>
                        </a>

                        <a href="{{ route('schedules.index') }}" title="Emploi du temps"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('schedules.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">📅</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Emploi du temps</span>
                        </a>

                        <a href="{{ route('messages.index') }}" title="Messagerie interne"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">💬</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Messagerie</span>
                        </a>

                        <a href="{{ route('profile.edit') }}" title="Mon Profil"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('profile.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">👤</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Mon Profil</span>
                        </a>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════════════════════════ --}}
                {{-- SIDEBAR STAFF / ADMINISTRATION : Contrôle d'accès strict (@can)   --}}
                {{-- ══════════════════════════════════════════════════════════════════ --}}
            @else
                <!-- Vue d'ensemble -->
                <div>
                    <div x-show="!sidebarCollapsed"
                        class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                        Vue d'ensemble
                    </div>
                    <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                    <div class="space-y-1">
                        <a href="{{ route('dashboard') }}" title="Tableau de Bord"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('dashboard') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">📊</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Tableau de Bord</span>
                        </a>
                        @can('view-stats')
                            <a href="{{ route('stats.index') }}" title="Statistiques & Analyses"
                                :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('stats.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                <span class="text-lg transition-transform group-hover:scale-110">📈</span>
                                <span x-show="!sidebarCollapsed" class="truncate">Statistiques</span>
                            </a>
                        @endcan
                    </div>
                </div>

                <!-- Structure Scolaire -->
                @canany(['view-academic-years', 'view-cycles-levels', 'view-classes', 'view-subjects'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Structure Scolaire
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                        <div class="space-y-1">
                            @can('view-academic-years')
                                <a href="{{ route('academic-years.index') }}" title="Années Scolaires"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('academic-years.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">📅</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Années Scolaires</span>
                                </a>
                            @endcan
                            @can('view-cycles-levels')
                                <a href="{{ route('cycles.index') }}" title="Cycles & Niveaux"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('cycles.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🏫</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Cycles & Niveaux</span>
                                </a>
                            @endcan
                            @can('view-classes')
                                <a href="{{ route('classes.index') }}" title="Classes"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('classes.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🚪</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Classes</span>
                                </a>
                            @endcan
                            @can('view-subjects')
                                <a href="{{ route('subjects.index') }}" title="Matières Enseignées"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('subjects.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">📚</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Matières</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endcanany

                <!-- Élèves & Acteurs -->
                @canany(['view-students', 'view-enrollments', 'view-pre-enrollments', 'view-guardians',
                    'view-teachers'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Élèves & Acteurs
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                        <div class="space-y-1">
                            @can('view-students')
                                <a href="{{ route('students.index') }}" title="Répertoire Élèves"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('students.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🎓</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Dossiers des Élèves</span>
                                </a>
                            @endcan
                            @can('view-enrollments')
                                <a href="{{ route('enrollments.index') }}" title="Gestion des Inscriptions"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('enrollments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">📋</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Inscriptions</span>
                                </a>
                            @endcan
                            @can('view-pre-enrollments')
                                <a href="{{ route('pre-enrollments.index') }}" title="Pré-inscriptions en Ligne"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('pre-enrollments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🌐</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Pré-inscriptions Web</span>
                                </a>
                            @endcan
                            @can('view-guardians')
                                <a href="{{ route('guardians.index') }}" title="Parents & Tuteurs Légaux"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('guardians.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">👨‍👩‍👧</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Parents & Tuteurs</span>
                                </a>
                            @endcan
                            @can('view-teachers')
                                <a href="{{ route('teachers.index') }}" title="Enseignants & Professeurs"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('teachers.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">👨‍🏫</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Enseignants</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endcanany

                <!-- Pédagogie & Résultats -->
                @canany(['view-assignments', 'view-schedules', 'view-evaluations', 'view-report-cards',
                    'view-attendances'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Pédagogie & Résultats
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>
                        <div class="space-y-1">
                            @can('view-assignments')
                                <a href="{{ route('assignments.index') }}" title="Affectations Cours"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('assignments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🔗</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Affectations Cours</span>
                                </a>
                            @endcan
                            @can('view-schedules')
                                <a href="{{ route('schedules.index') }}" title="Emploi du Temps"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('schedules.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">⏱️</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Emploi du Temps</span>
                                </a>
                            @endcan
                            @can('view-evaluations')
                                <a href="{{ route('evaluations.index') }}" title="Évaluations & Notes"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('evaluations.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">📝</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Évaluations & Notes</span>
                                </a>
                            @endcan
                            @can('view-report-cards')
                                <a href="{{ route('report-cards.index') }}" title="Bulletins de Notes"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('report-cards.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">📄</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Bulletins de Notes</span>
                                </a>
                            @endcan
                            @can('view-attendances')
                                <a href="{{ route('attendances.index') }}" title="Présences & Absences"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('attendances.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">✔️</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Présences & Absences</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endcanany

                <!-- Comptabilité -->
                @canany(['view-invoices', 'view-payments', 'view-expenses', 'view-fee-settings'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Comptabilité
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                        <div class="space-y-1">
                            @canany(['view-invoices', 'view-payments'])
                                <a href="{{ route('invoices.index') }}" title="Factures & Paiements"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('invoices.*') || request()->routeIs('payments.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">💳</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Factures & Paiements</span>
                                </a>
                            @endcanany
                            @canany(['view-expenses', 'view-expense-categories'])
                                <a href="{{ route('expenses.index') }}" title="Dépenses & Sorties"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('expenses.*') || request()->routeIs('expense-categories.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">💸</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Dépenses & Sorties</span>
                                </a>
                            @endcanany
                        </div>
                    </div>
                @endcanany

                <!-- Communication & Échanges -->
                <div>
                    <div x-show="!sidebarCollapsed"
                        class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                        Communication
                    </div>
                    <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                    <div class="space-y-1">
                        <a href="{{ route('messages.index') }}" title="Messagerie & Annonces"
                            :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                            class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('messages.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                            <span class="text-lg transition-transform group-hover:scale-110">💬</span>
                            <span x-show="!sidebarCollapsed" class="truncate">Messagerie & Annonces</span>
                        </a>
                    </div>
                </div>

                <!-- Portails (visible uniquement aux administrateurs pour prévisualisation) -->
                @canany(['view-users', 'view-roles'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Portails Spécifiques
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                        <div class="space-y-1">
                            <a href="{{ route('portal.parent') }}" title="Espace Parent"
                                :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('portal.parent') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                <span class="text-lg transition-transform group-hover:scale-110">👨‍👩‍👧‍👦</span>
                                <span x-show="!sidebarCollapsed" class="truncate">Espace Parent</span>
                            </a>
                            <a href="{{ route('portal.student') }}" title="Espace Élève"
                                :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('portal.student') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                <span class="text-lg transition-transform group-hover:scale-110">🎓</span>
                                <span x-show="!sidebarCollapsed" class="truncate">Espace Élève</span>
                            </a>
                        </div>
                    </div>
                @endcanany

                <!-- Administration Système -->
                @canany(['view-users', 'view-roles', 'manage-settings', 'edit-settings', 'view-settings'])
                    <div>
                        <div x-show="!sidebarCollapsed"
                            class="px-3 mb-1.5 text-[10px] font-extrabold tracking-widest text-amber-400/80 uppercase">
                            Administration
                        </div>
                        <div x-show="sidebarCollapsed" class="my-2 border-t border-purple-800/40"></div>

                        <div class="space-y-1">
                            @can('view-users')
                                <a href="{{ route('users.index') }}" title="Comptes Utilisateurs"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('users.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">👥</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Utilisateurs</span>
                                </a>
                            @endcan
                            @can('view-roles')
                                <a href="{{ route('roles.index') }}" title="Rôles & Habilitations"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('roles.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">🛡️</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Rôles & Habilitations</span>
                                </a>
                            @endcan
                            @canany(['manage-settings', 'edit-settings', 'view-settings'])
                                <a href="{{ route('settings.index') }}" title="Paramètres Établissement"
                                    :class="sidebarCollapsed ? 'justify-center px-0 py-3' : 'gap-3 px-3 py-2.5'"
                                    class="flex items-center rounded-xl transition-all duration-300 group {{ request()->routeIs('settings.*') ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white font-extrabold shadow-lg ring-1 ring-amber-400/50' : 'text-purple-100/80 hover:bg-white/10 hover:text-white' }}">
                                    <span class="text-lg transition-transform group-hover:scale-110">⚙️</span>
                                    <span x-show="!sidebarCollapsed" class="truncate">Paramètres</span>
                                </a>
                            @endcanany
                        </div>
                    </div>
                @endcanany

            @endif {{-- fin du if hasRole('Parent') / hasRole('Élève') / else --}}

        </nav>
    </div>
</aside>
