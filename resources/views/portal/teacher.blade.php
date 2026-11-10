<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h2 class="font-black text-2xl text-purple-950 leading-tight flex items-center gap-2">
                    <span>👨‍🏫</span>
                    <span>Espace Enseignant — Portail Pédagogique</span>
                </h2>
                <p class="text-xs text-slate-500 font-semibold mt-0.5">
                    Gestion quotidienne des cours, appels, notes, emplois du temps et communications scolaires
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs">
                    👑 Année active : {{ $activeYear?->name ?? '2025-2026' }}
                </span>
                @if ($activePeriod)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-purple-100 text-purple-900 border border-purple-300 shadow-2xs">
                        📖 {{ $activePeriod->name }}
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">

            {{-- 1. Bannière Institutionnelle Officielle Enseignant --}}
            <div class="bg-gradient-to-r from-purple-950 via-purple-900 to-indigo-950 text-white rounded-3xl p-6 shadow-xl border border-purple-800/40 flex flex-wrap justify-between items-center gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-amber-400 to-purple-600 flex items-center justify-center text-3xl shadow-lg ring-2 ring-amber-400/40 flex-shrink-0">
                        👨‍🏫
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black text-amber-400 uppercase tracking-widest">Espace Enseignant Officiel</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400/20 text-amber-300 border border-amber-400/30">
                                {{ $teacher?->matricule ?? 'ENS-OFFICIEL' }}
                            </span>
                        </div>
                        <div class="text-2xl font-black text-white mt-0.5">
                            {{ $teacher?->user?->name ?? auth()->user()->name }}
                        </div>
                        <div class="text-xs text-purple-200/90 font-medium flex items-center gap-2 mt-1">
                            <span>Spécialité : <strong class="text-amber-300">{{ $teacher?->speciality ?? 'Enseignement général' }}</strong></span>
                            @if ($teacher?->cycle)
                                <span>• Cycle : <strong class="text-white">{{ $teacher->cycle->name }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Sélecteur Enseignant pour les administrateurs en prévisualisation --}}
                @if ($allTeachers->isNotEmpty())
                    <div class="flex items-center gap-2 bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-2xl border border-white/20">
                        <span class="text-xs text-amber-300 font-bold">Aperçu Enseignant :</span>
                        <select onchange="window.location.href = '{{ route('portal.teacher') }}?teacher_id=' + this.value"
                                class="text-xs font-bold bg-purple-950 text-white border border-purple-700/80 rounded-xl px-2.5 py-1 focus:ring-amber-400 focus:border-amber-400">
                            @foreach ($allTeachers as $t)
                                <option value="{{ $t->id }}" {{ $teacher?->id === $t->id ? 'selected' : '' }}>
                                    {{ $t->user?->name ?? 'Enseignant #'.$t->id }} ({{ $t->matricule ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div class="px-4 py-1.5 bg-amber-400/20 border border-amber-400/40 rounded-full text-xs font-black text-amber-300 tracking-widest uppercase">
                        DISCIPLINE • TRAVAIL • SUCCÈS
                    </div>
                @endif
            </div>

            {{-- 2. Cartes KPIs Clés Pédagogiques --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- KPI 1 : Classes --}}
                <div class="bg-white rounded-2xl p-5 shadow-xs border border-slate-200/80 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Classes Assignées</span>
                        <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-900 flex items-center justify-center font-black text-base">
                            🏫
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-purple-950">{{ $kpis['classes_count'] }}</div>
                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5">
                            {{ $kpis['subjects_count'] }} matière(s) dispensée(s)
                        </div>
                    </div>
                </div>

                {{-- KPI 2 : Total Élèves --}}
                <div class="bg-white rounded-2xl p-5 shadow-xs border border-slate-200/80 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Élèves Suivis</span>
                        <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-900 flex items-center justify-center font-black text-base">
                            👥
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-slate-900">{{ $kpis['total_students'] }}</div>
                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5">
                            Apprenants au total
                        </div>
                    </div>
                </div>

                {{-- KPI 3 : Volume Horaire --}}
                <div class="bg-white rounded-2xl p-5 shadow-xs border border-slate-200/80 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Charge Hebdomadaire</span>
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-900 flex items-center justify-center font-black text-base">
                            ⏱️
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-amber-700">{{ $kpis['weekly_hours'] }}</div>
                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5">
                            Cours programmés / semaine
                        </div>
                    </div>
                </div>

                {{-- KPI 4 : Évaluations Réalisées --}}
                <div class="bg-white rounded-2xl p-5 shadow-xs border border-slate-200/80 hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Évaluations Saisies</span>
                        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-900 flex items-center justify-center font-black text-base">
                            📝
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-2xl font-black text-emerald-700">{{ $kpis['evaluations_count'] }}</div>
                        <div class="text-[11px] font-semibold text-slate-500 mt-0.5">
                            Devoirs & interrogations
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. Barre d'Actions Pédagogiques Rapides --}}
            <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                <div class="text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-3">
                    ⚡ Actions Pédagogiques Rapides
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <a href="{{ route('attendances.create') }}"
                       class="flex items-center gap-3 p-3 rounded-xl bg-purple-50 hover:bg-purple-100 border border-purple-200/80 transition group">
                        <div class="w-10 h-10 rounded-lg bg-purple-900 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform">
                            📋
                        </div>
                        <div>
                            <div class="text-xs font-black text-purple-950">Faire l'appel</div>
                            <div class="text-[11px] font-semibold text-slate-500">Présences du jour</div>
                        </div>
                    </a>

                    <a href="{{ route('evaluations.index') }}"
                       class="flex items-center gap-3 p-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200/80 transition group">
                        <div class="w-10 h-10 rounded-lg bg-amber-600 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform">
                            ✍️
                        </div>
                        <div>
                            <div class="text-xs font-black text-amber-950">Saisir des notes</div>
                            <div class="text-[11px] font-semibold text-slate-500">Devoirs & contrôles</div>
                        </div>
                    </a>

                    <a href="#schedules-section"
                       class="flex items-center gap-3 p-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition group">
                        <div class="w-10 h-10 rounded-lg bg-indigo-900 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform">
                            📅
                        </div>
                        <div>
                            <div class="text-xs font-black text-indigo-950">Mon Emploi du Temps</div>
                            <div class="text-[11px] font-semibold text-slate-500">Planning de la semaine</div>
                        </div>
                    </a>

                    <a href="{{ route('messages.index') }}"
                       class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition group">
                        <div class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform relative">
                            💬
                            @if ($unreadMessagesCount > 0)
                                <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-red-500 text-white text-[9px] font-black flex items-center justify-center">
                                    {{ $unreadMessagesCount }}
                                </span>
                            @endif
                        </div>
                        <div>
                            <div class="text-xs font-black text-emerald-950">Messagerie Interne</div>
                            <div class="text-[11px] font-semibold text-slate-500">Contact école & parents</div>
                        </div>
                    </a>
                </div>
            </div>

            {{-- 4. Programme du Jour (Aujourd'hui) --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                            <span>🕒</span>
                            <span>Cours programmés aujourd'hui ({{ $currentDayFr }})</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">
                            Vos séances de cours prévues ce jour au Complexe Scolaire Les Rois du Sahel
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-600 bg-slate-100 px-3 py-1 rounded-full">
                            {{ $todayCourses->count() }} cours aujourd'hui
                        </span>
                        @if ($todayAttendances->isNotEmpty())
                            <span class="text-xs font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full flex items-center gap-1">
                                <span>✓</span> <span>{{ $todayAttendances->count() }} présences notées</span>
                            </span>
                        @endif
                    </div>
                </div>

                @if ($todayCourses->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($todayCourses as $course)
                            @php
                                $startTime = substr($course->start_time, 0, 5);
                                $endTime = substr($course->end_time, 0, 5);
                                $isCurrent = $course->time_status === 'current';
                                $isPast = $course->time_status === 'past';
                            @endphp
                            <div class="p-4 rounded-2xl border transition-all duration-200 {{ $isCurrent ? 'bg-gradient-to-br from-amber-50 to-purple-50 border-amber-300 ring-2 ring-amber-400/40 shadow-md' : ($isPast ? 'bg-slate-50/70 border-slate-200 opacity-80' : 'bg-white border-slate-200 shadow-xs hover:border-purple-300') }}">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-black px-2.5 py-1 rounded-lg {{ $isCurrent ? 'bg-amber-400 text-purple-950' : 'bg-purple-900 text-white' }}">
                                        {{ $startTime }} - {{ $endTime }}
                                    </span>
                                    @if ($isCurrent)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-black text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600 animate-ping"></span>
                                            En cours
                                        </span>
                                    @elseif ($isPast)
                                        <span class="text-[11px] font-bold text-slate-400">Terminé</span>
                                    @else
                                        <span class="text-[11px] font-bold text-indigo-600">À venir</span>
                                    @endif
                                </div>

                                <div class="mt-2">
                                    <div class="text-sm font-black text-slate-900">
                                        {{ $course->subject?->name ?? 'Matière' }}
                                    </div>
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-600 mt-1">
                                        <span class="flex items-center gap-1">
                                            <span>🏫</span>
                                            <span>{{ $course->schoolClass?->name ?? 'Classe' }}</span>
                                        </span>
                                        <span class="flex items-center gap-1 text-slate-500">
                                            <span>🚪</span>
                                            <span>{{ $course->room_number ?? 'Salle N/A' }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between">
                                    <a href="{{ route('attendances.create', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id, 'date' => now()->toDateString()]) }}"
                                       class="w-full text-center text-xs font-black py-2 px-3 rounded-xl bg-purple-900 text-amber-300 hover:bg-purple-800 transition flex items-center justify-center gap-1.5">
                                        <span>📋</span>
                                        <span>Faire l'appel de ce cours</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-10 text-center bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                        <div class="text-4xl mb-2">🎉</div>
                        <div class="text-sm font-bold text-slate-700">Aucun cours programmé aujourd'hui ({{ $currentDayFr }})</div>
                        <p class="text-xs text-slate-400 max-w-md mx-auto mt-1">
                            Vous n'avez pas de créneau horaire enregistré pour cette journée. Consultez l'emploi du temps hebdomadaire ci-dessous pour voir vos prochains cours.
                        </p>
                    </div>
                @endif
            </div>

            {{-- 5. Mes Classes & Matières Affectées --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                            <span>📚</span>
                            <span>Mes Classes & Matières Prises en Charge</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">
                            Liste officielle des groupes d'élèves et enseignements attribués pour l'année scolaire active
                        </p>
                    </div>
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-3 py-1 rounded-full self-start sm:self-auto">
                        {{ $assignedClasses->count() }} classe(s) assignée(s)
                    </span>
                </div>

                @if ($assignedClasses->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($assignedClasses as $class)
                            @php
                                $classAssignments = $assignments->where('class_id', $class->id);
                                $classStudentsCount = \App\Models\Enrollment::where('class_id', $class->id)
                                    ->where('academic_year_id', $activeYear?->id ?? 0)
                                    ->where('status', 'VALIDE')
                                    ->count();
                            @endphp
                            <div class="p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs hover:shadow-sm transition">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md">
                                            {{ $class->level?->cycle?->name ?? 'Cycle' }}
                                        </span>
                                        <h4 class="text-lg font-black text-slate-900 mt-1">{{ $class->name }}</h4>
                                        <div class="text-xs font-bold text-slate-500 mt-0.5">
                                            Niveau : {{ $class->level?->name ?? 'Général' }}
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-lg font-black text-purple-950">{{ $classStudentsCount }}</div>
                                        <div class="text-[10px] font-bold text-slate-400">élèves</div>
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-100">
                                    <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">
                                        Matière(s) enseignée(s) :
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($classAssignments as $asgn)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                                <span>📖</span>
                                                <span>{{ $asgn->subject?->name ?? 'Matière' }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <a href="{{ route('attendances.create', ['class_id' => $class->id]) }}"
                                       class="text-center text-xs font-bold py-2 px-2 rounded-xl bg-purple-50 text-purple-950 hover:bg-purple-100 border border-purple-200 transition">
                                        📋 Appel
                                    </a>
                                    <a href="{{ route('evaluations.index', ['class_id' => $class->id]) }}"
                                       class="text-center text-xs font-bold py-2 px-2 rounded-xl bg-amber-50 text-amber-950 hover:bg-amber-100 border border-amber-200 transition">
                                        📝 Notes
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-10 text-center bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                        <div class="text-3xl mb-2">📁</div>
                        <div class="text-sm font-bold text-slate-700">Aucune classe assignée pour le moment</div>
                        <p class="text-xs text-slate-400 max-w-md mx-auto mt-1">
                            L'administration de l'établissement n'a pas encore configuré vos affectations de classes pour cette année scolaire.
                        </p>
                    </div>
                @endif
            </div>

            {{-- 6. Emploi du Temps Hebdomadaire Complet --}}
            <div id="schedules-section" class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4"
                 x-data="{ activeDay: '{{ $currentDayFr === 'DIMANCHE' ? 'LUNDI' : $currentDayFr }}' }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                            <span>📅</span>
                            <span>Emploi du Temps Hebdomadaire</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">
                            Visualisez votre planning pédagogique complet jour par jour
                        </p>
                    </div>

                    {{-- Boutons sélecteurs de jour --}}
                    <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-2xl">
                        @foreach (['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI'] as $day)
                            @php
                                $dayCoursesCount = ($schedulesByDay[$day] ?? collect())->count();
                            @endphp
                            <button type="button"
                                    @click="activeDay = '{{ $day }}'"
                                    :class="activeDay === '{{ $day }}' ? 'bg-purple-950 text-amber-300 font-black shadow-xs' : 'text-slate-600 hover:text-purple-950 font-bold'"
                                    class="px-3 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5">
                                <span>{{ ucfirst(strtolower(substr($day, 0, 3))) }}</span>
                                @if ($dayCoursesCount > 0)
                                    <span class="text-[10px] px-1.5 py-0.2 rounded-full"
                                          :class="activeDay === '{{ $day }}' ? 'bg-amber-400 text-purple-950 font-black' : 'bg-slate-200 text-slate-700'">
                                        {{ $dayCoursesCount }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Contenu par jour --}}
                @foreach (['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI'] as $day)
                    @php
                        $dayCourses = $schedulesByDay[$day] ?? collect();
                    @endphp
                    <div x-show="activeDay === '{{ $day }}'" class="space-y-3">
                        @if ($dayCourses->isNotEmpty())
                            <div class="overflow-hidden rounded-2xl border border-slate-200">
                                <table class="min-w-full divide-y divide-slate-200">
                                    <thead class="bg-purple-950 text-white text-xs font-black uppercase tracking-wider">
                                        <tr>
                                            <th class="py-3 px-4 text-left">Horaire</th>
                                            <th class="py-3 px-4 text-left">Matière</th>
                                            <th class="py-3 px-4 text-left">Classe & Niveau</th>
                                            <th class="py-3 px-4 text-left">Salle</th>
                                            <th class="py-3 px-4 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white text-xs font-medium text-slate-800">
                                        @foreach ($dayCourses as $course)
                                            <tr class="hover:bg-purple-50/50 transition">
                                                <td class="py-3.5 px-4 font-black text-purple-950">
                                                    {{ substr($course->start_time, 0, 5) }} - {{ substr($course->end_time, 0, 5) }}
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <span class="font-extrabold text-slate-900 text-sm">
                                                        {{ $course->subject?->name ?? 'Matière' }}
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4">
                                                    <span class="px-2.5 py-1 rounded-lg bg-purple-50 text-purple-900 font-bold border border-purple-200">
                                                        {{ $course->schoolClass?->name ?? 'Classe' }}
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 font-semibold text-slate-600">
                                                    🚪 {{ $course->room_number ?? 'Salle N/A' }}
                                                </td>
                                                <td class="py-3.5 px-4 text-right">
                                                    <a href="{{ route('attendances.create', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id]) }}"
                                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-purple-950 font-black transition">
                                                        <span>📋</span>
                                                        <span>Faire l'appel</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="py-8 text-center bg-slate-50 rounded-2xl border border-slate-100">
                                <div class="text-2xl mb-1">☕</div>
                                <div class="text-xs font-bold text-slate-600">Aucun cours dispensé le {{ strtolower($day) }}</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- 7. Dernières Évaluations & Notes Pédagogiques --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                            <span>📝</span>
                            <span>Dernières Évaluations & Saisie des Notes</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">
                            Historique de vos devoirs, interrogations et compositions avec accès direct à la grille des notes
                        </p>
                    </div>
                    <a href="{{ route('evaluations.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-black text-purple-900 hover:text-amber-600 transition">
                        <span>Voir toutes mes évaluations</span>
                        <span>→</span>
                    </a>
                </div>

                @if ($evaluations->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50 text-[11px] font-black uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="py-3 px-4 text-left">Date</th>
                                    <th class="py-3 px-4 text-left">Évaluation & Titre</th>
                                    <th class="py-3 px-4 text-left">Classe</th>
                                    <th class="py-3 px-4 text-left">Matière</th>
                                    <th class="py-3 px-4 text-center">Barème / Coeff</th>
                                    <th class="py-3 px-4 text-center">Notes Saisies</th>
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white text-xs font-medium text-slate-800">
                                @foreach ($evaluations as $eval)
                                    @php
                                        $gradesCount = $eval->grades->count();
                                    @endphp
                                    <tr class="hover:bg-purple-50/40 transition">
                                        <td class="py-3.5 px-4 font-bold text-slate-600">
                                            {{ $eval->evaluation_date ? $eval->evaluation_date->format('d/m/Y') : 'N/A' }}
                                        </td>
                                        <td class="py-3.5 px-4 font-black text-purple-950">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $eval->type === 'DEVOIR' ? 'bg-blue-100 text-blue-900' : ($eval->type === 'COMPOSITION' ? 'bg-amber-100 text-amber-900' : 'bg-purple-100 text-purple-900') }}">
                                                    {{ $eval->type }}
                                                </span>
                                                <span>{{ $eval->title }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 font-bold text-slate-800">
                                            {{ $eval->schoolClass?->name ?? 'Classe' }}
                                        </td>
                                        <td class="py-3.5 px-4 font-semibold text-slate-600">
                                            {{ $eval->subject?->name ?? 'Matière' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center font-bold text-slate-700">
                                            /{{ (int)$eval->max_score }} (coeff {{ (int)$eval->coefficient }})
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-black {{ $gradesCount > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                {{ $gradesCount }} note(s)
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <a href="{{ route('evaluations.grades', $eval) }}"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-purple-900 text-amber-300 font-bold hover:bg-purple-800 transition">
                                                <span>✍️</span>
                                                <span>Saisir / Modifier</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="py-8 text-center bg-slate-50/60 rounded-2xl border border-dashed border-slate-200">
                        <div class="text-3xl mb-1">📝</div>
                        <div class="text-xs font-bold text-slate-600">Aucune évaluation enregistrée récemment</div>
                        <a href="{{ route('evaluations.index') }}" class="inline-block mt-3 text-xs font-black text-purple-900 hover:text-amber-600 underline">
                            + Créer une nouvelle évaluation
                        </a>
                    </div>
                @endif
            </div>

            {{-- 8. Messagerie Interne & Alertes Institutionnelles --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                            <span>📢</span>
                            <span>Communications Scolaires & Messagerie</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">
                            Notes de service, alertes administratives et messages internes
                        </p>
                    </div>
                    <a href="{{ route('messages.index') }}"
                       class="text-xs font-black text-purple-900 hover:text-amber-600 transition">
                        Ouvrir la messagerie →
                    </a>
                </div>

                @if ($recentMessages->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($recentMessages as $msg)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-purple-900 text-amber-400 flex items-center justify-center text-sm font-black flex-shrink-0 mt-0.5">
                                    💬
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="text-xs font-black text-slate-900 truncate">
                                            {{ $msg->subject }}
                                        </div>
                                        <div class="text-[10px] font-bold text-slate-400 flex-shrink-0">
                                            {{ $msg->created_at ? $msg->created_at->diffForHumans() : '' }}
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 line-clamp-2 mt-1">
                                        {{ $msg->body }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-6 text-center text-slate-400 text-xs font-bold">
                        Aucun nouveau message pour le moment.
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

