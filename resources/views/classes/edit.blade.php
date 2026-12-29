<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-black text-2xl text-purple-950 leading-tight">✏️ Modifier — {{ $schoolClass->name }}</h2>
            <a href="{{ route('classes.index') }}"
               class="text-xs font-black text-purple-900 hover:underline">
                ← Retour aux classes
            </a>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 animate-fade-in-up" x-data="{
            levels: @js(
                $levels->map(
                    fn ($l) => [
                        'id' => $l->id,
                        'name' => $l->name,
                        'code' => $l->code,
                        'cycle_id' => $l->cycle_id,
                        'cycle_name' => $l->cycle?->name ?? 'Général',
                        'is_maternelle' => (bool) $l->cycle?->isMaternelle(),
                        'is_primaire' => (bool) $l->cycle?->isPrimaire(),
                        'is_college' => (bool) $l->cycle?->isCollege(),
                        'is_lycee' => (bool) $l->cycle?->isLycee(),
                    ],
                )->values()
            ),
            teachers: @js($teachers),
            selectedLevelId: '{{ old('level_id', $schoolClass->level_id) }}',
            selectedTeacherId: '{{ old('main_teacher_id', $schoolClass->main_teacher_id ?? '') }}',

            get currentLevel() {
                return this.levels.find(l => String(l.id) === String(this.selectedLevelId)) || null;
            },

            get filteredTeachers() {
                if (!this.currentLevel) {
                    return this.teachers;
                }
                return this.teachers.filter(t => {
                    if (String(t.id) === String(this.selectedTeacherId)) return true;
                    if (this.currentLevel.is_maternelle) return t.is_maternelle;
                    if (this.currentLevel.is_primaire) return t.is_primaire;
                    if (this.currentLevel.is_college || this.currentLevel.is_lycee) {
                        return t.is_secondary || (!t.is_maternelle && !t.is_primaire);
                    }
                    return true;
                });
            },

            teacherLabel(t) {
                const spec = (t.speciality || '').trim();
                const cyc = (t.cycle_name || '').trim();
                const detail = spec && cyc && spec.toLowerCase() !== cyc.toLowerCase()
                    ? `${spec} — ${cyc}`
                    : (cyc || spec || 'Enseignant');
                let label = `${t.name} (${detail})`;
                if (t.occupied_class_name) {
                    label += ` · Déjà titulaire de ${t.occupied_class_name}`;
                }
                return label;
            }
        }">
            <div class="bg-white shadow-xl rounded-3xl p-8 border border-slate-200/80">
                <form method="POST" action="{{ route('classes.update', $schoolClass) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    {{-- Année scolaire active en lecture seule --}}
                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Année Scolaire Active
                        </label>
                        <div class="w-full px-4 py-2.5 text-sm font-black bg-purple-50 text-purple-900 border border-purple-200 rounded-xl flex items-center justify-between">
                            <span>📅 {{ $schoolClass->academicYear->name }}</span>
                            <span class="text-[11px] font-extrabold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full">✅ Active</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Niveau Pédagogique <span class="text-rose-500">*</span>
                        </label>
                        <select name="level_id" required x-model="selectedLevelId"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                            @foreach ($levelsByCycle as $cycleName => $cycleLevels)
                                <optgroup label="{{ $cycleName }}">
                                    @foreach ($cycleLevels as $level)
                                        <option value="{{ $level->id }}" {{ old('level_id', $schoolClass->level_id) == $level->id ? 'selected' : '' }}>
                                            {{ $level->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('level_id') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Nom de la Classe <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" required value="{{ old('name', $schoolClass->name) }}"
                               class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        @error('name') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Capacité d'élèves (max) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="capacity" min="1" max="100" required
                               value="{{ old('capacity', $schoolClass->capacity ?? 40) }}"
                               class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        @error('capacity') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                                Enseignant Principal / Titulaire (Optionnel)
                            </label>
                            <span class="text-[11px] font-bold text-slate-400" x-show="currentLevel" style="display:none">
                                Filtré pour : <strong class="text-purple-900" x-text="currentLevel ? currentLevel.cycle_name : ''"></strong>
                            </span>
                        </div>
                        <select name="main_teacher_id" x-model="selectedTeacherId"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                            <option value="">-- Aucun --</option>
                            <template x-for="teacher in filteredTeachers" :key="teacher.id">
                                <option :value="teacher.id"
                                        :disabled="Boolean(teacher.occupied_class_name)"
                                        :selected="String(selectedTeacherId) === String(teacher.id)"
                                        x-text="teacherLabel(teacher)"></option>
                            </template>
                        </select>
                        @error('main_teacher_id') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                        <p class="text-[11px] text-slate-400 font-semibold mt-1">
                            La liste s'ajuste automatiquement selon le cycle sélectionné. Les titulaires Maternelle/Primaire déjà affectés à une autre classe sont verrouillés.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <a href="{{ route('classes.index') }}"
                           class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Annuler
                        </a>
                        <x-primary-button class="bg-purple-900 hover:bg-purple-800 shadow-md">
                            💾 Mettre à jour
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
