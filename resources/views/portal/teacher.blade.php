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

    @php
        $classesWithStudents = $assignedClasses->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'cycle' => $c->level?->cycle?->name ?? '',
                'students' => $c->enrollments->filter(fn($e) => $e->student)->map(function ($e) {
                    return [
                        'id' => $e->student->id,
                        'name' => trim($e->student->last_name . ' ' . $e->student->first_name),
                        'first_name' => $e->student->first_name,
                        'last_name' => $e->student->last_name,
                        'matricule' => $e->student->matricule,
                        'gender' => $e->student->gender,
                    ];
                })->sort(function ($a, $b) {
                    $cmp = strcasecmp((string) $a['last_name'], (string) $b['last_name']);
                    return $cmp === 0 ? strcasecmp((string) $a['first_name'], (string) $b['first_name']) : $cmp;
                })->values(),
            ];
        });
    @endphp

    <div x-data="{
        disciplineModalOpen: false,
        studentsModalOpen: false,
        studentsModalClassId: '{{ $assignedClasses->first()?->id ?? '' }}',
        studentSearchQuery: '',
        assignedClasses: {{ \Illuminate\Support\Js::from($classesWithStudents) }},
        selectedClassId: '{{ $assignedClasses->first()?->id ?? '' }}',
        selectedStudentId: '',
        incidentType: 'Bavardages répétés / Perturbation de cours',
        gravity: 'Moyenne',
        description: '',
        get currentStudents() {
            const cls = this.assignedClasses.find(c => c.id == this.selectedClassId);
            return cls ? cls.students : [];
        },
        get studentsModalClass() {
            return this.assignedClasses.find(c => c.id == this.studentsModalClassId);
        },
        get filteredClassStudents() {
            if (!this.studentsModalClass) return [];
            const q = this.studentSearchQuery.trim().toLowerCase();
            if (!q) return this.studentsModalClass.students;
            return this.studentsModalClass.students.filter(s =>
                (s.name && s.name.toLowerCase().includes(q)) ||
                (s.matricule && s.matricule.toLowerCase().includes(q))
            );
        },
        openStudentsModal(classId = null) {
            if (classId) {
                this.studentsModalClassId = classId;
            } else if (this.assignedClasses.length > 0 && !this.studentsModalClassId) {
                this.studentsModalClassId = this.assignedClasses[0].id;
            }
            this.studentSearchQuery = '';
            this.studentsModalOpen = true;
        },
        openDisciplineForClass(classId, studentId = null) {
            this.selectedClassId = classId;
            this.selectedStudentId = studentId || '';
            this.incidentType = 'Bavardages répétés / Perturbation de cours';
            this.gravity = 'Moyenne';
            this.description = '';
            this.disciplineModalOpen = true;
        },
        reportStudentFromList(studentId) {
            this.openDisciplineForClass(this.studentsModalClassId, studentId);
        }
    }" class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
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
                            {{ $teacher?->user?->name ?? (auth()->user()?->name ?? 'Enseignant') }}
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
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <button type="button" @click="openStudentsModal()"
                            class="flex items-center gap-3 p-3 rounded-xl bg-blue-50 hover:bg-blue-100 border border-blue-200/80 transition group text-left">
                        <div class="w-10 h-10 rounded-lg bg-blue-600 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform">
                            👥
                        </div>
                        <div>
                            <div class="text-xs font-black text-blue-950">Listes d'élèves</div>
                            <div class="text-[11px] font-semibold text-slate-500">Effectifs par classe</div>
                        </div>
                    </button>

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

                    <button type="button" @click="disciplineModalOpen = true"
                            class="flex items-center gap-3 p-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200/80 transition group text-left">
                        <div class="w-10 h-10 rounded-lg bg-rose-600 text-white flex items-center justify-center text-lg shadow-xs group-hover:scale-105 transition-transform">
                            ⚠️
                        </div>
                        <div>
                            <div class="text-xs font-black text-rose-950">Signaler indiscipline</div>
                            <div class="text-[11px] font-semibold text-slate-500">Rapport à la direction</div>
                        </div>
                    </button>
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
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-200/60 grid grid-cols-2 gap-2">
                                    <a href="{{ route('attendances.create', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id, 'date' => now()->toDateString()]) }}"
                                       class="text-center text-xs font-black py-2 px-2 rounded-xl bg-purple-900 text-amber-300 hover:bg-purple-800 transition flex items-center justify-center gap-1.5">
                                        <span>📋</span>
                                        <span>Faire l'appel</span>
                                    </a>
                                    <a href="{{ route('evaluations.index', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id]) }}"
                                       class="text-center text-xs font-black py-2 px-2 rounded-xl bg-amber-50 text-amber-950 hover:bg-amber-100 border border-amber-300 transition flex items-center justify-center gap-1.5">
                                        <span>📝</span>
                                        <span>Saisir notes</span>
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

                                <div class="mt-4 grid grid-cols-4 gap-2">
                                    <button type="button"
                                            @click="openStudentsModal({{ $class->id }})"
                                            class="text-center text-xs font-bold py-2 px-1 rounded-xl bg-blue-50 text-blue-950 hover:bg-blue-100 border border-blue-200 transition">
                                        👥 Liste
                                    </button>
                                    <a href="{{ route('attendances.create', ['class_id' => $class->id]) }}"
                                       class="text-center text-xs font-bold py-2 px-1 rounded-xl bg-purple-50 text-purple-950 hover:bg-purple-100 border border-purple-200 transition">
                                        📋 Appel
                                    </a>
                                    <a href="{{ route('evaluations.index', ['class_id' => $class->id]) }}"
                                       class="text-center text-xs font-bold py-2 px-1 rounded-xl bg-amber-50 text-amber-950 hover:bg-amber-100 border border-amber-200 transition">
                                        📝 Notes
                                    </a>
                                    <button type="button"
                                            @click="openDisciplineForClass({{ $class->id }})"
                                            class="text-center text-xs font-bold py-2 px-1 rounded-xl bg-rose-50 text-rose-950 hover:bg-rose-100 border border-rose-200 transition">
                                        ⚠️ Signaler
                                    </button>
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
                                                <td class="py-3.5 px-4 text-right">
                                                    <div class="inline-flex items-center justify-end gap-2">
                                                        <a href="{{ route('attendances.create', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id]) }}"
                                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-purple-950 font-black transition">
                                                            <span>📋</span>
                                                            <span>Faire l'appel</span>
                                                        </a>
                                                        <a href="{{ route('evaluations.index', ['class_id' => $course->class_id, 'subject_id' => $course->subject_id]) }}"
                                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-950 border border-amber-300 font-black transition">
                                                            <span>📝</span>
                                                            <span>Saisir notes</span>
                                                        </a>
                                                    </div>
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

            {{-- Modal de signalement d'indiscipline (Portail Enseignant) --}}
            <div x-show="disciplineModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 overflow-y-auto"
                 aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="disciplineModalOpen"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                         @click="disciplineModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="disciplineModalOpen"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                         class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200/80">
                        <form method="POST" action="{{ route('teacher.discipline.report') }}">
                            @csrf
                            <input type="hidden" name="class_id" :value="selectedClassId">

                            <div class="px-6 pt-6 pb-4 bg-gradient-to-r from-amber-500 to-amber-600 flex items-center justify-between text-white">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-xl backdrop-blur-xs">
                                        ⚠️
                                    </div>
                                    <div>
                                        <h3 class="font-black text-lg text-white leading-tight">Signaler une indiscipline</h3>
                                        <p class="text-xs text-amber-100 font-medium">Rapport officiel transmis à l'administration</p>
                                    </div>
                                </div>
                                <button type="button" @click="disciplineModalOpen = false" class="text-white/80 hover:text-white text-xl font-black">
                                    &times;
                                </button>
                            </div>

                            <div class="p-6 space-y-4">
                                {{-- Sélection de la classe --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Classe concernée *</label>
                                    <select x-model="selectedClassId" @change="selectedStudentId = ''" required
                                            class="w-full text-xs border-purple-300 rounded-xl focus:ring-purple-500 focus:border-purple-500 font-semibold">
                                        <template x-for="c in assignedClasses" :key="c.id">
                                            <option :value="c.id" x-text="c.name + ' (' + c.cycle + ')'"></option>
                                        </template>
                                    </select>
                                </div>

                                {{-- Sélection de l'élève --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Élève concerné *</label>
                                    <select name="student_id" x-model="selectedStudentId" required
                                            class="w-full text-xs border-purple-300 rounded-xl focus:ring-purple-500 focus:border-purple-500 font-semibold">
                                        <option value="">Sélectionnez un élève…</option>
                                        <template x-for="st in currentStudents" :key="st.id">
                                            <option :value="st.id" x-text="st.name + ' (' + (st.matricule || 'N/A') + ')'"></option>
                                        </template>
                                    </select>
                                    <p x-show="currentStudents.length === 0" class="text-[11px] text-amber-600 mt-1">
                                        Aucun élève trouvé dans cette classe.
                                    </p>
                                </div>

                                {{-- Motif d'indiscipline --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Motif / Infraction constatée *</label>
                                    <select name="incident_type" x-model="incidentType" required
                                            class="w-full text-xs border-purple-300 rounded-xl focus:ring-purple-500 focus:border-purple-500 font-semibold">
                                        <option value="Bavardages répétés / Perturbation de cours">Bavardages répétés / Perturbation de cours</option>
                                        <option value="Insolence / Manque de respect">Insolence / Manque de respect</option>
                                        <option value="Refus de travail / Devoir non fait">Refus de travail / Devoir non fait</option>
                                        <option value="Retard injustifié au cours">Retard injustifié au cours</option>
                                        <option value="Absence injustifiée du cours">Absence injustifiée du cours</option>
                                        <option value="Utilisation du téléphone en classe">Utilisation du téléphone en classe</option>
                                        <option value="Bagarre / Violences verbales ou physiques">Bagarre / Violences verbales ou physiques</option>
                                        <option value="Oubli répété de matériel scolaire">Oubli répété de matériel scolaire</option>
                                        <option value="Dégradation de matériel">Dégradation de matériel</option>
                                        <option value="Autre motif d'indiscipline">Autre motif d'indiscipline</option>
                                    </select>
                                </div>

                                {{-- Niveau de gravité --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Niveau de gravité *</label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="gravity" value="Faible" x-model="gravity" class="sr-only">
                                            <div :class="gravity === 'Faible' ? 'bg-emerald-50 border-emerald-500 text-emerald-800 font-black ring-2 ring-emerald-300' : 'bg-slate-50 border-slate-200 text-slate-600 font-semibold'"
                                                 class="p-2.5 rounded-xl border text-center text-xs transition">
                                                Faible
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="gravity" value="Moyenne" x-model="gravity" class="sr-only">
                                            <div :class="gravity === 'Moyenne' ? 'bg-amber-50 border-amber-500 text-amber-800 font-black ring-2 ring-amber-300' : 'bg-slate-50 border-slate-200 text-slate-600 font-semibold'"
                                                 class="p-2.5 rounded-xl border text-center text-xs transition">
                                                Moyenne
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="gravity" value="Élevée" x-model="gravity" class="sr-only">
                                            <div :class="gravity === 'Élevée' ? 'bg-red-50 border-red-500 text-red-800 font-black ring-2 ring-red-300' : 'bg-slate-50 border-slate-200 text-slate-600 font-semibold'"
                                                 class="p-2.5 rounded-xl border text-center text-xs transition">
                                                Élevée
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                {{-- Description --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Détails et circonstances des faits *</label>
                                    <textarea name="description" x-model="description" rows="3" required minlength="5"
                                              placeholder="Décrivez précisément les faits constatés, l'attitude de l'élève et vos observations…"
                                              class="w-full text-xs border-purple-300 rounded-xl focus:ring-purple-500 focus:border-purple-500"></textarea>
                                </div>

                                {{-- Note d'information --}}
                                <div class="p-3 bg-blue-50/70 border border-blue-200 rounded-xl text-[11px] text-blue-800 font-medium flex items-center gap-2">
                                    <span>ℹ️</span>
                                    <span>Ce signalement sera transmis directement au bureau de la Surveillance et à la Direction.</span>
                                </div>
                            </div>

                            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                                <button type="button" @click="disciplineModalOpen = false"
                                        class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800 rounded-xl transition">
                                    Annuler
                                </button>
                                <button type="submit"
                                        class="px-5 py-2.5 text-xs font-black text-white bg-purple-950 hover:bg-purple-900 rounded-xl transition shadow-md">
                                    Transmettre à l'administration
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Modal Liste Nominative des Élèves (Portail Enseignant) --}}
            <div x-show="studentsModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 overflow-y-auto"
                 aria-labelledby="students-modal-title" role="dialog" aria-modal="true">
                <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="studentsModalOpen"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                         @click="studentsModalOpen = false"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="studentsModalOpen"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                         class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-slate-200/80">

                        {{-- En-tête de la modale --}}
                        <div class="px-6 pt-5 pb-4 bg-gradient-to-r from-blue-700 via-blue-800 to-indigo-900 text-white flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-xl backdrop-blur-xs">
                                    👥
                                </div>
                                <div>
                                    <h3 class="font-black text-lg text-white leading-tight">
                                        Liste Nominative — <span x-text="studentsModalClass ? studentsModalClass.name : ''"></span>
                                    </h3>
                                    <p class="text-xs text-blue-100 font-medium">
                                        <span x-text="studentsModalClass ? studentsModalClass.students.length : 0"></span> élève(s) inscrit(s) • <span x-text="studentsModalClass ? studentsModalClass.cycle : ''"></span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="studentsModalOpen = false" class="text-white/80 hover:text-white text-2xl font-black leading-none">
                                &times;
                            </button>
                        </div>

                        <div class="p-5 space-y-4">
                            {{-- Sélecteur de classe par pastilles (Changement rapide de classe comme sur mobile) --}}
                            <div x-show="assignedClasses.length > 1" class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-thin">
                                <span class="text-[11px] font-bold text-slate-400 uppercase shrink-0">Classe :</span>
                                <template x-for="c in assignedClasses" :key="c.id">
                                    <button type="button"
                                            @click="studentsModalClassId = c.id"
                                            :class="studentsModalClassId == c.id ? 'bg-blue-600 text-white font-black shadow-xs ring-2 ring-blue-300' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 font-semibold'"
                                            class="px-3 py-1 rounded-full text-xs transition shrink-0 whitespace-nowrap">
                                        <span x-text="c.name"></span>
                                    </button>
                                </template>
                            </div>

                            {{-- Champ de recherche instantanée --}}
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 text-sm">
                                    🔍
                                </span>
                                <input type="text"
                                       x-model="studentSearchQuery"
                                       placeholder="Rechercher un élève par nom ou matricule..."
                                       class="w-full pl-10 pr-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 font-medium placeholder-slate-400">
                                <button type="button"
                                        x-show="studentSearchQuery.length > 0"
                                        @click="studentSearchQuery = ''"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs">
                                    ✕
                                </button>
                            </div>

                            {{-- Liste des élèves --}}
                            <div class="max-h-96 overflow-y-auto rounded-xl border border-slate-100 divide-y divide-slate-100 bg-white">
                                <template x-for="(st, index) in filteredClassStudents" :key="st.id">
                                    <div class="p-3 sm:px-4 flex items-center justify-between gap-3 hover:bg-slate-50/80 transition">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 text-xs font-black flex items-center justify-center shrink-0">
                                                <span x-text="index + 1"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-xs sm:text-sm text-slate-900 truncate" x-text="st.name"></div>
                                                <div class="text-[11px] text-slate-400 font-medium">
                                                    Matricule : <span class="font-semibold text-slate-600" x-text="st.matricule || 'N/A'"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <span x-show="st.gender === 'F' || st.gender === 'FEMININ' || st.gender === 'Femme' || st.gender === 'Fille'"
                                                  class="px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">
                                                Fille
                                            </span>
                                            <span x-show="st.gender === 'M' || st.gender === 'MASCULIN' || st.gender === 'Homme' || st.gender === 'Garçon'"
                                                  class="px-2 py-0.5 rounded-md text-[10px] font-black bg-blue-50 text-blue-700 border border-blue-200">
                                                Garçon
                                            </span>

                                            <button type="button"
                                                    @click="reportStudentFromList(st.id)"
                                                    title="Signaler une indiscipline"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 transition shadow-2xs">
                                                <span>⚠️</span>
                                                <span class="hidden sm:inline">Signaler</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                {{-- Aucun résultat --}}
                                <div x-show="filteredClassStudents.length === 0" class="py-12 text-center text-slate-400">
                                    <div class="text-3xl mb-2">🔍</div>
                                    <div class="text-xs font-bold text-slate-600">Aucun élève trouvé</div>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Vérifiez vos termes de recherche ou la classe sélectionnée.</p>
                                </div>
                            </div>
                        </div>

                        {{-- Pied de modale --}}
                        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <div>
                                Total affiché : <span class="font-black text-slate-800" x-text="filteredClassStudents.length"></span> élève(s)
                            </div>
                            <button type="button" @click="studentsModalOpen = false"
                                    class="px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-900 bg-white border border-slate-200 rounded-xl transition shadow-2xs">
                                Fermer
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

