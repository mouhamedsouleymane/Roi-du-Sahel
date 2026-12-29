<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-0.5">
                    {{ $selectedClass?->level->cycle->name ?? '–' }} · {{ $activeYear?->name ?? '–' }}
                </p>
                <h2 class="font-black text-2xl text-purple-950 leading-tight">
                    {{ request()->routeIs('attendances.edit') ? 'Corriger la Feuille d\'Appel' : 'Nouvelle Feuille d\'Appel' }}
                </h2>
            </div>
            <div class="flex items-center gap-2">
                @php
                    $isTeacherOnly = (auth()->user()?->teacher !== null || auth()->user()?->hasRole('Enseignant'))
                        && !auth()->user()?->hasRole(['Super Admin', 'Directeur', 'Censeur', 'Surveillant Général', 'Secrétaire', 'Fondatrice', 'Comptable']);
                @endphp
                @if($isTeacherOnly)
                    <a href="{{ route('portal.teacher') }}"
                       class="px-4 py-2.5 text-xs font-black bg-purple-100 text-purple-950 rounded-xl hover:bg-purple-200 transition shadow-sm flex items-center gap-1.5">
                        <span>←</span>
                        <span>Mon Espace Enseignant</span>
                    </a>
                @endif
                @if($selectedClassId)
                    <a href="{{ route('attendances.show', ['class_id' => $selectedClassId]) }}"
                       class="px-4 py-2.5 text-xs font-black bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition shadow-sm">
                        ← Feuilles de la classe
                    </a>
                @else
                    <a href="{{ route('attendances.index') }}"
                       class="px-4 py-2.5 text-xs font-black bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition shadow-sm">
                        ← Liste des classes
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div x-data="{
        disciplineModalOpen: false,
        disciplineStudentId: null,
        disciplineStudentName: '',
        disciplineStudentMatricule: '',
        disciplineClassName: '{{ addslashes($selectedClass?->name ?? '') }}',
        disciplineClassId: '{{ $selectedClassId }}',
        incidentType: 'Bavardages répétés / Perturbation de cours',
        gravity: 'Moyenne',
        description: '',
        openDisciplineModal(id, name, matricule) {
            this.disciplineStudentId = id;
            this.disciplineStudentName = name;
            this.disciplineStudentMatricule = matricule;
            this.incidentType = 'Bavardages répétés / Perturbation de cours';
            this.gravity = 'Moyenne';
            this.description = '';
            this.disciplineModalOpen = true;
        }
    }" class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">


            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-800 px-4 py-3 rounded-2xl">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{-- Filtres --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6">
                <h3 class="text-sm font-black text-purple-950 mb-4">Paramètres de la feuille</h3>
                <form method="GET"
                      action="{{ request()->routeIs('attendances.edit') ? route('attendances.edit') : route('attendances.create') }}"
                      data-no-confirm="true">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 items-end">

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Classe</label>
                        @if ($classes->count() > 1)
                            <select name="class_id" onchange="this.form.submit()"
                                    class="w-full text-xs border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500 font-bold">
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>
                                        {{ $cls->level->cycle->name }} — {{ $cls->name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="class_id" value="{{ $selectedClassId }}" />
                            <div class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5 bg-slate-50 font-black text-slate-700">
                                {{ $selectedClass?->level->cycle->name }} — {{ $selectedClass?->name }}
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Date</label>
                        <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                               class="w-full text-xs border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500 font-bold" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Matière <span class="font-semibold text-slate-400">(optionnel)</span></label>
                        <select name="subject_id" onchange="this.form.submit()"
                                class="w-full text-xs border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500 font-bold">
                            <option value="">— Appel général —</option>
                            @foreach ($subjects as $sbj)
                                <option value="{{ $sbj->id }}" {{ $subjectId == $sbj->id ? 'selected' : '' }}>
                                    {{ $sbj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            {{-- Tableau d'appel --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden">

                {{-- En-tête du tableau --}}
                <div class="px-6 py-5 bg-purple-950 flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <h3 class="text-lg font-black text-white">{{ $selectedClass?->name ?? '–' }}</h3>
                        <p class="text-xs text-purple-300 font-semibold mt-0.5">
                            {{ \Carbon\Carbon::parse($date)->translatedFormat('l d F Y') }}
                            @if ($subjectId)
                                · {{ $subjects->firstWhere('id', $subjectId)?->name }}
                            @else
                                · Appel général
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="setAllStatus('PRESENT')"
                                class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-black rounded-xl transition">
                            Tous présents
                        </button>
                        <button type="button" onclick="setAllStatus('ABSENT')"
                                class="px-3 py-1.5 bg-red-500 hover:bg-red-400 text-white text-xs font-black rounded-xl transition">
                            Tous absents
                        </button>
                    </div>
                </div>

                <form method="POST"
                      action="{{ request()->routeIs('attendances.edit') ? route('attendances.update') : route('attendances.store') }}"
                      data-confirm="{{ request()->routeIs('attendances.edit') ? 'Écraser la feuille existante avec ces nouvelles valeurs ?' : 'Enregistrer cette feuille d\'appel ?' }}">
                    @csrf
                    @if (request()->routeIs('attendances.edit')) @method('PUT') @endif
                    <input type="hidden" name="class_id"        value="{{ $selectedClassId }}" />
                    <input type="hidden" name="attendance_date" value="{{ $date }}" />
                    <input type="hidden" name="subject_id"      value="{{ $subjectId }}" />

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-black text-slate-500 uppercase w-10">#</th>
                                    <th class="px-4 py-3 text-left text-xs font-black text-slate-500 uppercase">Matricule</th>
                                    <th class="px-4 py-3 text-left text-xs font-black text-slate-500 uppercase">Élève</th>
                                    <th class="px-4 py-3 text-center text-xs font-black text-slate-500 uppercase">Statut</th>
                                    <th class="px-4 py-3 text-left text-xs font-black text-slate-500 uppercase">Motif / Observation</th>
                                    <th class="px-4 py-3 text-center text-xs font-black text-slate-500 uppercase w-28">Discipline</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($students as $i => $student)
                                    @php $record = $student->attendances->first(); $currentStatus = $record?->status ?? 'PRESENT'; @endphp
                                    <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-slate-50/40' }} hover:bg-purple-50/30 transition">
                                        <td class="px-4 py-3.5 text-sm text-slate-400 font-bold">{{ $i + 1 }}</td>
                                        <td class="px-4 py-3.5 text-xs font-mono font-black text-purple-900">
                                            {{ $student->matricule }}
                                            <input type="hidden" name="attendances[{{ $i }}][student_id]" value="{{ $student->id }}" />
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-7 h-7 rounded-full bg-purple-100 flex items-center justify-center shrink-0">
                                                    <span class="text-[10px] font-black text-purple-800">{{ mb_strtoupper(mb_substr($student->last_name, 0, 1)) }}</span>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-black text-slate-900">{{ $student->last_name }}</div>
                                                    <div class="text-[11px] text-slate-400 font-semibold">{{ $student->first_name }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            <div class="inline-flex rounded-xl p-1 bg-slate-100 gap-1">
                                                <label class="px-3 py-1 rounded-lg text-xs font-black cursor-pointer transition-all has-[:checked]:bg-emerald-500 has-[:checked]:text-white text-slate-500 hover:text-slate-800">
                                                    <input type="radio" name="attendances[{{ $i }}][status]" value="PRESENT" class="sr-only status-radio" {{ $currentStatus === 'PRESENT' ? 'checked' : '' }} />
                                                    Présent
                                                </label>
                                                <label class="px-3 py-1 rounded-lg text-xs font-black cursor-pointer transition-all has-[:checked]:bg-red-500 has-[:checked]:text-white text-slate-500 hover:text-slate-800">
                                                    <input type="radio" name="attendances[{{ $i }}][status]" value="ABSENT" class="sr-only status-radio" {{ $currentStatus === 'ABSENT' ? 'checked' : '' }} />
                                                    Absent
                                                </label>
                                                <label class="px-3 py-1 rounded-lg text-xs font-black cursor-pointer transition-all has-[:checked]:bg-amber-500 has-[:checked]:text-white text-slate-500 hover:text-slate-800">
                                                    <input type="radio" name="attendances[{{ $i }}][status]" value="RETARD" class="sr-only status-radio" {{ $currentStatus === 'RETARD' ? 'checked' : '' }} />
                                                    Retard
                                                </label>
                                                <label class="px-3 py-1 rounded-lg text-xs font-black cursor-pointer transition-all has-[:checked]:bg-blue-500 has-[:checked]:text-white text-slate-500 hover:text-slate-800">
                                                    <input type="radio" name="attendances[{{ $i }}][status]" value="EXCUSE" class="sr-only status-radio" {{ $currentStatus === 'EXCUSE' ? 'checked' : '' }} />
                                                    Excusé
                                                </label>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <input type="text" name="attendances[{{ $i }}][reason]" value="{{ $record?->reason ?? '' }}"
                                                   placeholder="Raison médicale, voyage…"
                                                   class="w-full text-xs border-purple-300 rounded-xl focus:ring-purple-500 focus:border-purple-500" />
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            <button type="button"
                                                    @click="openDisciplineModal({{ $student->id }}, '{{ addslashes($student->last_name . ' ' . $student->first_name) }}', '{{ $student->matricule }}')"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-black bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100 transition shadow-2xs"
                                                    title="Signaler une indiscipline de l'élève à l'administration">
                                                <span>⚠️</span>
                                                <span>Signaler</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-12 text-center text-sm text-slate-400 italic">
                                            Aucun élève inscrit (statut VALIDE) dans cette classe.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($students->isNotEmpty())
                        <div class="p-5 bg-slate-50 border-t border-slate-100 flex flex-wrap justify-between items-center gap-3">
                            <span class="text-xs text-slate-400 font-semibold">{{ $students->count() }} élève(s)</span>
                            <button type="submit"
                                    class="px-6 py-2.5 bg-purple-950 hover:bg-purple-900 text-white text-xs font-black rounded-xl transition shadow-md">
                                {{ request()->routeIs('attendances.edit') ? 'Mettre à jour la Feuille' : 'Enregistrer la Feuille d\'Appel' }}
                            </button>
                        </div>
                    @endif
                </form>
            </div>

            {{-- Modal de signalement d'indiscipline --}}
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
                            <input type="hidden" name="student_id" :value="disciplineStudentId">
                            <input type="hidden" name="class_id" :value="disciplineClassId">

                            <div class="px-6 pt-6 pb-4 bg-gradient-to-r from-amber-500 to-amber-600 flex items-center justify-between text-white">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-xl backdrop-blur-xs">
                                        ⚠️
                                    </div>
                                    <div>
                                        <h3 class="font-black text-lg text-white leading-tight">Signaler une indiscipline</h3>
                                        <p class="text-xs text-amber-100 font-medium">Rapport transmis à l'administration</p>
                                    </div>
                                </div>
                                <button type="button" @click="disciplineModalOpen = false" class="text-white/80 hover:text-white text-xl font-black">
                                    &times;
                                </button>
                            </div>

                            <div class="p-6 space-y-4">
                                {{-- Encadré élève --}}
                                <div class="p-3.5 rounded-2xl bg-purple-50/60 border border-purple-100 flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-purple-200 text-purple-900 flex items-center justify-center font-black text-sm">
                                        👤
                                    </div>
                                    <div>
                                        <div class="text-sm font-black text-purple-950" x-text="disciplineStudentName"></div>
                                        <div class="text-[11px] font-semibold text-slate-500">
                                            Matricule : <span x-text="disciplineStudentMatricule"></span> · Classe : {{ $selectedClass?->name ?? 'Classe' }}
                                        </div>
                                    </div>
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
                                    <span>Ce rapport sera directement transmis au bureau de la Surveillance et à la Direction.</span>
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

        </div>
    </div>

    <script>
        function setAllStatus(status) {
            document.querySelectorAll(`.status-radio[value="${status}"]`).forEach(r => r.checked = true);
        }
    </script>
</x-app-layout>
