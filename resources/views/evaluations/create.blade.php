<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-black text-2xl text-purple-950 leading-tight">
                ➕ Créer une Évaluation
            </h2>
            <a href="{{ route('evaluations.index') }}" class="text-xs font-black text-purple-900 hover:underline">
                ← Retour aux évaluations
            </a>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">

            <div class="bg-white shadow-xl rounded-3xl p-8 border border-slate-200/80">
                <form method="POST" action="{{ route('evaluations.store') }}" class="space-y-6"
                      x-data="{
                          classId: '{{ old('class_id', '') }}',
                          maxScore: '{{ old('max_score', '') }}',
                          classScales: {{ Js::from($classes->mapWithKeys(fn($c) => [(string) $c->id => (int) $c->defaultMaxScore()])) }},
                          init() {
                              if (!this.maxScore) {
                                  this.syncScale();
                              }
                          },
                          syncScale() {
                              this.maxScore = String(this.classScales[String(this.classId)] ?? 20);
                          }
                      }">
                    @csrf

                    <div>
                        <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Intitulé de l'Évaluation *</label>
                        <input type="text" name="title" required placeholder="DS1 Mathématiques T1"
                               value="{{ old('title') }}"
                               class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        @error('title') <span class="text-xs text-red-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Classe *</label>
                            <select name="class_id" x-model="classId" @change="syncScale()" required class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Choisir --</option>
                                @foreach ($classes as $cls)
                                    <option value="{{ $cls->id }}" {{ old('class_id') == $cls->id ? 'selected' : '' }}>
                                        {{ $cls->level->cycle->name }} — {{ $cls->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Période *</label>
                            <select name="period_id" required class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Choisir la période --</option>
                                @php
                                    $trimestres = $periods->where('type', 'TRIMESTRE')->sortBy('order');
                                    $semestres = $periods->where('type', 'SEMESTRE')->sortBy('order');
                                @endphp
                                @if ($trimestres->isNotEmpty())
                                    <optgroup label="── TRIMESTRES (Maternelle & Primaire) ──">
                                        @foreach ($trimestres as $period)
                                            <option value="{{ $period->id }}" {{ old('period_id') == $period->id ? 'selected' : '' }}>
                                                {{ $period->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if ($semestres->isNotEmpty())
                                    <optgroup label="── SEMESTRES (Collège & Lycée) ──">
                                        @foreach ($semestres as $period)
                                            <option value="{{ $period->id }}" {{ old('period_id') == $period->id ? 'selected' : '' }}>
                                                {{ $period->name }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Matière *</label>
                            <select name="subject_id" required class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                <option value="">-- Choisir --</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                                        {{ $subject->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Date de l'Évaluation *</label>
                            <input type="date" name="evaluation_date" required value="{{ old('evaluation_date') }}"
                                   class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Type *</label>
                            <select name="type" required class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">
                                @foreach (\App\Models\EvaluationType::activeCached() as $et)
                                    <option value="{{ $et->code }}" {{ old('type') == $et->code ? 'selected' : '' }}>
                                        {{ $et->label }} ({{ $et->short_label }} · {{ $et->bucket }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Note Maximale</label>
                            <input type="number" name="max_score" min="1" max="100" step="0.5" x-model="maxScore"
                                   class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <a href="{{ route('evaluations.index') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Annuler
                        </a>
                        <x-primary-button class="bg-purple-900 hover:bg-purple-800 shadow-md">
                            💾 Créer l'Évaluation
                        </x-primary-button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
