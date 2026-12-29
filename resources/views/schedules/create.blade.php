<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-black text-2xl text-purple-950 leading-tight flex items-center gap-2">
                    <span>➕</span>
                    <span>Nouveau Créneau — {{ $selectedClass->name }}</span>
                </h2>
                <p class="text-xs text-slate-500 font-semibold mt-1">
                    {{ $selectedClass->level?->cycle?->name }} • {{ $selectedClass->level?->name }} • Année {{ $activeYear?->name }}
                </p>
            </div>
            <a href="{{ route('classes.show', $selectedClass) }}"
                class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-purple-950 font-black text-xs rounded-xl transition shadow-xs">
                ← Retour à {{ $selectedClass->name }}
            </a>
        </div>
    </x-slot>

    @php
        $teacherList = $teachers
            ->map(function ($t) {
                $spec = trim((string) ($t->speciality ?? ''));
                $cyc = trim((string) ($t->cycle?->name ?? ''));
                $detail = $spec && $cyc && mb_strtolower($spec) !== mb_strtolower($cyc)
                    ? "{$spec} — {$cyc}"
                    : ($spec ?: ($cyc ?: 'Enseignant'));

                return [
                    'id' => $t->id,
                    'name' => $t->user?->name ?? '',
                    'detail' => $detail,
                ];
            })
            ->values();

        $subjectList = $subjects
            ->map(function ($s) use ($coefficientsBySubject) {
                $coeff = $coefficientsBySubject->get($s->id);

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'code' => $s->code ?? '',
                    'coefficient' => $coeff?->coefficient,
                    'weekly_hours' => $coeff?->weekly_hours,
                ];
            })
            ->values();

        $assignmentList = $classAssignments
            ->map(fn ($a) => [
                'id' => $a->id,
                'subject_id' => $a->subject_id,
                'subject_name' => $a->subject?->name ?? '',
                'subject_code' => $a->subject?->code ?? '',
                'teacher_id' => $a->teacher_id,
                'teacher_name' => $a->teacher?->user?->name ?? '',
                'label' => ($a->subject?->name ?? '').' — '.($a->teacher?->user?->name ?? ''),
            ])
            ->values();
    @endphp

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen" x-data="{
        mode: '{{ $classAssignments->isNotEmpty() && !old('subject_id') ? 'assignment' : 'manual' }}',
        allTeachers: {{ Js::from($teacherList) }},
        allSubjects: {{ Js::from($subjectList) }},
        allAssignments: {{ Js::from($assignmentList) }},

        subjectId: '{{ old('subject_id', '') }}',
        teacherId: '{{ old('teacher_id', $defaultTeacherId ?? '') }}',
        isSecondary: {{ $selectedClass->isSecondary() ? 'true' : 'false' }},
        secondaryPeriod: '{{ old('secondary_period', $selectedSecondaryPeriod ?? '1') }}',
        secondaryPeriods: {{ Js::from(\App\Models\Schedule::SECONDARY_PERIODS) }},
        startTime: '{{ old('start_time', $selectedStartTime ?? '08:00') }}',
        endTime: '{{ old('end_time', $selectedEndTime ?? '09:00') }}',

        init() {
            if (this.isSecondary) {
                this.syncSecondaryPeriod();
            }
        },

        syncSecondaryPeriod() {
            if (!this.isSecondary) return;
            const p = this.secondaryPeriods[this.secondaryPeriod];
            if (p) {
                this.startTime = p.start;
                this.endTime = p.end;
            }
        },

        onSubjectSelect(newSubjectId) {
            this.subjectId = newSubjectId;
            const found = this.allAssignments.find(a => String(a.subject_id) === String(newSubjectId));
            if (found) {
                this.teacherId = String(found.teacher_id);
            }
        },

        onAssignmentSelect(e) {
            const val = e.target.value;
            if (!val) {
                this.subjectId = '';
                this.teacherId = '{{ $defaultTeacherId ?? '' }}';
                return;
            }
            const parts = val.split('_');
            this.subjectId = parts[0];
            this.teacherId = parts[1];
        }
    }">
        <div class="w-full px-4 sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">

            {{-- Alertes Erreurs / Collisions --}}
            @if ($errors->any())
                <div class="bg-rose-50 border-l-4 border-rose-500 p-5 rounded-2xl shadow-xs">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl">⚠️</span>
                        <div>
                            <h3 class="text-sm font-black text-rose-900 uppercase tracking-wide">
                                Conflit ou erreur de programmation
                            </h3>
                            <ul class="text-xs font-bold text-rose-700 mt-1 space-y-1 list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <div class="bg-white shadow-xl rounded-3xl p-8 border border-slate-200/80 space-y-6">

                {{-- En-tête avec bascule de mode --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Paramètres du créneau</h3>
                        <p class="text-xs text-slate-500">
                            Les matières sont pré-remplies selon le programme du niveau <strong>{{ $selectedClass->level?->name }}</strong>
                        </p>
                    </div>
                    @if ($classAssignments->isNotEmpty())
                        <div class="flex items-center bg-slate-100 p-1 rounded-xl shrink-0">
                            <button type="button" @click="mode = 'assignment'"
                                :class="mode === 'assignment' ? 'bg-white shadow-xs text-purple-950 font-black' : 'text-slate-600 font-bold hover:text-slate-900'"
                                class="px-3 py-1.5 text-xs rounded-lg transition">
                                🔗 Cours Officiel ({{ $classAssignments->count() }})
                            </button>
                            <button type="button" @click="mode = 'manual'"
                                :class="mode === 'manual' ? 'bg-white shadow-xs text-purple-950 font-black' : 'text-slate-600 font-bold hover:text-slate-900'"
                                class="px-3 py-1.5 text-xs rounded-lg transition">
                                ✍️ Matières du Niveau ({{ $subjects->count() }})
                            </button>
                        </div>
                    @endif
                </div>

                <form method="POST" action="{{ route('schedules.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}" />

                    {{-- ── 1. CLASSE VERROUILLÉE EN LECTURE SEULE ── --}}
                    <div class="p-4 rounded-2xl bg-gradient-to-r from-purple-50 via-slate-50 to-indigo-50/40 border border-purple-200 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-purple-900 text-amber-300 flex items-center justify-center text-lg font-black shrink-0">
                                🏫
                            </span>
                            <div>
                                <div class="text-[11px] font-extrabold text-purple-700 uppercase tracking-wider">
                                    Classe sélectionnée
                                </div>
                                <div class="text-sm font-black text-purple-950">
                                    {{ $selectedClass->name }} — {{ $selectedClass->level?->name }} ({{ $selectedClass->level?->cycle?->name }})
                                </div>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                            📅 {{ $activeYear?->name }}
                        </span>
                    </div>

                    {{-- ── 2. CHOIX MATIÈRE DU NIVEAU & ENSEIGNANT ── --}}

                    {{-- Mode 1 : Affectations officielles de la classe --}}
                    @if ($classAssignments->isNotEmpty())
                        <div x-show="mode === 'assignment'"
                            class="bg-purple-50/50 p-5 rounded-2xl border border-purple-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-black text-purple-950 uppercase tracking-wider">
                                    📚 Cours & Enseignant Attitré <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-bold text-purple-700">
                                    {{ $classAssignments->count() }} cours officiel(s)
                                </span>
                            </div>

                            <select @change="onAssignmentSelect($event)"
                                class="w-full text-sm font-bold border-purple-200 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500 bg-white">
                                <option value="">-- Choisir un cours officiel de {{ $selectedClass->name }} --</option>
                                @foreach ($classAssignments as $assign)
                                    <option value="{{ $assign->subject_id }}_{{ $assign->teacher_id }}"
                                        {{ old('subject_id') == $assign->subject_id && old('teacher_id') == $assign->teacher_id ? 'selected' : '' }}>
                                        📚 {{ $assign->subject?->name }} — 👨‍🏫 {{ $assign->teacher?->user?->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] font-bold text-purple-700">
                                💡 Pré-sélectionne automatiquement l'enseignant officiel affecté à cette matière pour {{ $selectedClass->name }}.
                            </p>
                        </div>
                    @endif

                    {{-- Mode 2 : Matières du niveau & Enseignant --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6" x-show="mode === 'manual'">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">
                                    Matière du niveau ({{ $selectedClass->level?->name }}) <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-bold {{ $hasLevelSubjects ? 'text-purple-700' : 'text-amber-600' }}">
                                    {{ $hasLevelSubjects ? $subjects->count().' matière(s) au programme' : 'Toutes matières (aucun coeff défini)' }}
                                </span>
                            </div>
                            <select name="subject_id" x-model="subjectId" @change="onSubjectSelect($event.target.value)"
                                :required="mode === 'manual'"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Choisir une matière --</option>
                                @foreach ($subjects as $sbj)
                                    @php $coeff = $coefficientsBySubject->get($sbj->id); @endphp
                                    <option value="{{ $sbj->id }}" {{ old('subject_id') == $sbj->id ? 'selected' : '' }}>
                                        {{ $sbj->name }}{{ $sbj->code ? ' ('.$sbj->code.')' : '' }}{{ $coeff ? ' — Coeff '.$coeff->coefficient : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">
                                    Enseignant <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] font-bold text-slate-400">
                                    Cycle {{ $selectedClass->level?->cycle?->name }}
                                </span>
                            </div>
                            <select name="teacher_id" x-model="teacherId" :required="mode === 'manual'"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Choisir un enseignant --</option>
                                @foreach ($teacherList as $t)
                                    <option value="{{ $t['id'] }}" {{ old('teacher_id', $defaultTeacherId) == $t['id'] ? 'selected' : '' }}>
                                        {{ $t['name'] }} ({{ $t['detail'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Inputs cachés si mode assignment --}}
                    <template x-if="mode === 'assignment'">
                        <div>
                            <input type="hidden" name="subject_id" :value="subjectId" required />
                            <input type="hidden" name="teacher_id" :value="teacherId" required />
                        </div>
                    </template>

                    {{-- ── 3. PARAMÈTRES HORAIRES ── --}}
                    @if ($isPrefilledSlot ?? false)
                        <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-base font-black shrink-0">
                                    🕒
                                </span>
                                <div>
                                    <div class="text-[11px] font-extrabold text-emerald-800 uppercase tracking-wider">
                                        Créneau pré-rempli
                                    </div>
                                    <div class="text-sm font-black text-slate-900">
                                        {{ ucfirst(strtolower($selectedDay)) }} • {{ \App\Models\Schedule::formatSlotLabel($selectedStartTime, $selectedEndTime, $selectedClass->isSecondary()) }} ({{ $selectedStartTime }} - {{ $selectedEndTime }})
                                    </div>
                                </div>
                            </div>
                            <span class="text-[11px] font-bold text-emerald-700 bg-white px-2.5 py-1 rounded-full border border-emerald-200">
                                Sélectionnez uniquement la matière
                            </span>
                            <input type="hidden" name="day_of_week" value="{{ $selectedDay }}" />
                            <input type="hidden" name="start_time" value="{{ $selectedStartTime }}" />
                            <input type="hidden" name="end_time" value="{{ $selectedEndTime }}" />
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
                            <div>
                                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                    Jour <span class="text-rose-500">*</span>
                                </label>
                                <select name="day_of_week" required
                                    class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                    @foreach ($selectedClass->isSecondary()
                                        ? ['LUNDI' => 'Lundi', 'MARDI' => 'Mardi', 'MERCREDI' => 'Mercredi', 'JEUDI' => 'Jeudi', 'VENDREDI' => 'Vendredi']
                                        : ['LUNDI' => 'Lundi', 'MARDI' => 'Mardi', 'MERCREDI' => 'Mercredi', 'JEUDI' => 'Jeudi', 'VENDREDI' => 'Vendredi', 'SAMEDI' => 'Samedi'] as $val => $label)
                                        <option value="{{ $val }}"
                                            {{ old('day_of_week', $selectedDay) === $val ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($selectedClass->isSecondary())
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                        Créneau Horaire (Collège / Lycée) <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="secondary_period" x-model="secondaryPeriod" @change="syncSecondaryPeriod()" required
                                        class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                        @foreach (\App\Models\Schedule::SECONDARY_PERIODS as $num => $period)
                                            <option value="{{ $num }}" {{ old('secondary_period', $selectedSecondaryPeriod ?? '1') == $num ? 'selected' : '' }}>
                                                {{ $period['label'] }} ({{ $period['start'] }} - {{ $period['end'] }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="start_time" :value="startTime">
                                    <input type="hidden" name="end_time" :value="endTime">
                                </div>
                            @else
                                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                            Heure Début <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="time" name="start_time" x-model="startTime" required
                                            class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                                    </div>

                                    <div>
                                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                            Heure Fin <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="time" name="end_time" x-model="endTime" required
                                            class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                        <a href="{{ route('classes.show', $selectedClass) }}"
                            class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Annuler
                        </a>
                        <x-primary-button class="bg-purple-900 hover:bg-purple-950 shadow-md">
                            💾 Enregistrer et Planifier le Créneau
                        </x-primary-button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
