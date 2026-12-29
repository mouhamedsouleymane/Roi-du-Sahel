<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-black text-2xl text-purple-950 leading-tight">➕ Nouvelle Classe</h2>
            <a href="{{ route('classes.index') }}" class="text-xs font-black text-purple-900 hover:underline">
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
            existingClassesByLevel: @js($existingClassesByLevel),
            selectedLevelId: '{{ old('level_id', $selectedLevelId ?? '') }}',
            section: 'A',
            name: @js(old('name', '')),
            selectedTeacherId: '{{ old('main_teacher_id', '') }}',

            init() {
                if (this.selectedLevelId && !this.name) {
                    this.onLevelChange();
                }
            },

            get currentLevel() {
                return this.levels.find(l => String(l.id) === String(this.selectedLevelId)) || null;
            },

            get existingClasses() {
                if (!this.currentLevel) return [];
                return this.existingClassesByLevel[this.currentLevel.id] || [];
            },

            get isLycee() {
                return Boolean(this.currentLevel && this.currentLevel.is_lycee);
            },

            get availableSections() {
                return this.isLycee ? ['1', '2', '3', 'A', 'B'] : ['A', 'B', 'C', 'D'];
            },

            getLevelPrefix() {
                if (!this.currentLevel) return '';
                const code = (this.currentLevel.code || '').toUpperCase().trim();
                const map = {
                    'PS': 'Petite Section',
                    'MS': 'Moyenne Section',
                    'GS': 'Grande Section',
                    'CI': 'CI',
                    'CP': 'CP',
                    'CE1': 'CE1',
                    'CE2': 'CE2',
                    'CM1': 'CM1',
                    'CM2': 'CM2',
                    '6EME': '6ème',
                    '5EME': '5ème',
                    '4EME': '4ème',
                    '3EME': '3ème',
                    '2NDE_A': '2nde A',
                    '2NDE_C': '2nde C',
                    '1ERE_A': '1ère A',
                    '1ERE_C': '1ère C',
                    '1ERE_D': '1ère D',
                    'TLE_A': 'Terminale A',
                    'TLE_C': 'Terminale C',
                    'TLE_D': 'Terminale D'
                };
                return map[code] || this.currentLevel.name;
            },

            buildNameForSection(sec) {
                const prefix = this.getLevelPrefix();
                if (!prefix) return '';
                const separator = this.isLycee && /^\d+$/.test(sec) ? '' : ' ';
                return prefix + separator + sec;
            },

            onLevelChange() {
                if (!this.currentLevel) return;
                const existingLower = this.existingClasses.map(c => c.toLowerCase());
                const firstFree = this.availableSections.find(sec => !existingLower.includes(this.buildNameForSection(sec).toLowerCase()));
                this.section = firstFree || this.availableSections[0];
                this.name = this.buildNameForSection(this.section);

                // Réinitialiser l'enseignant s'il ne correspond plus au cycle choisi
                if (this.selectedTeacherId) {
                    const stillValid = this.filteredTeachers.some(t => String(t.id) === String(this.selectedTeacherId) && !t.occupied_class_name);
                    if (!stillValid) {
                        this.selectedTeacherId = '';
                    }
                }
            },

            setSection(sec) {
                this.section = sec;
                this.name = this.buildNameForSection(sec);
            },

            get filteredTeachers() {
                if (!this.currentLevel) {
                    return this.teachers;
                }
                return this.teachers.filter(t => {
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
                <form method="POST" action="{{ route('classes.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Année Scolaire Active
                        </label>
                        <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">
                        <div class="w-full px-4 py-2.5 text-sm font-black bg-purple-50 text-purple-900 border border-purple-200 rounded-xl flex items-center justify-between">
                            <span>📅 {{ $activeYear?->name ?? 'Aucune année active' }}</span>
                            <span class="text-[11px] font-extrabold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full">✅ Active</span>
                        </div>
                        @error('academic_year_id')
                            <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Niveau Pédagogique <span class="text-rose-500">*</span>
                        </label>
                        <select name="level_id" required x-model="selectedLevelId" @change="onLevelChange()"
                            class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                            <option value="">-- Choisir un niveau --</option>
                            @foreach ($levelsByCycle as $cycleName => $cycleLevels)
                                <optgroup label="{{ $cycleName }}">
                                    @foreach ($cycleLevels as $level)
                                        <option value="{{ $level->id }}" {{ old('level_id', $selectedLevelId) == $level->id ? 'selected' : '' }}>
                                            {{ $level->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('level_id')
                            <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span>
                        @enderror

                        <div x-show="existingClasses.length > 0" style="display:none"
                            class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-slate-500">
                            <span>Classes déjà créées ({{ $activeYear?->name }}) :</span>
                            <template x-for="clsName in existingClasses" :key="clsName">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-extrabold" x-text="clsName"></span>
                            </template>
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                                Nom de la Classe <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center gap-1.5" x-show="selectedLevelId" style="display:none">
                                <span class="text-[11px] font-bold text-slate-400">Sections rapides :</span>
                                <template x-for="s in availableSections" :key="s">
                                    <button type="button" @click="setSection(s)"
                                        :class="section === s ? 'bg-purple-900 text-amber-300 ring-2 ring-purple-600' : 'bg-purple-100 hover:bg-purple-200 text-purple-900'"
                                        class="px-2.5 py-0.5 text-[11px] font-black rounded-lg transition">
                                        <span x-text="s"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <input type="text" name="name" required placeholder="ex: 6ème A" x-model="name"
                            class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        @error('name')
                            <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                            Capacité d'élèves (max) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="capacity" min="1" max="100" required
                            value="{{ old('capacity', 40) }}"
                            class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        @error('capacity')
                            <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span>
                        @enderror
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
                        @error('main_teacher_id')
                            <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span>
                        @enderror
                        <p class="text-[11px] text-slate-400 font-semibold mt-1">
                            La liste s'ajuste automatiquement selon le cycle sélectionné. Les titulaires Maternelle/Primaire déjà affectés sont verrouillés.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <a href="{{ route('classes.index') }}"
                            class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Annuler
                        </a>
                        <x-primary-button class="bg-purple-900 hover:bg-purple-800 shadow-md">
                            💾 Enregistrer la Classe
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
