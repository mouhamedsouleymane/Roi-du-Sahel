@php
    $colorClasses = [
        'Violet' => 'bg-purple-600',
        'Jaune' => 'bg-amber-500',
        'Vert' => 'bg-green-600',
        'Bleu' => 'bg-blue-600',
        'Rouge' => 'bg-red-600',
    ];
    $colorClass = $colorClasses[$cycle->uniform_tshirt_color] ?? 'bg-gray-500';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-black text-2xl text-purple-950 leading-tight">
                🏛️ Fiche Cycle — {{ $cycle->name }}
                @if (! $cycle->is_active)
                    <span class="text-xs font-bold uppercase tracking-wider px-2 py-1 rounded-full bg-gray-200 text-gray-600 ml-2">
                        Inactif
                    </span>
                @endif
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('cycles.edit', $cycle) }}" class="px-4 py-2 text-xs font-black bg-amber-500 hover:bg-amber-600 text-white rounded-xl transition shadow-sm">
                    ✏️ Modifier
                </a>
                <a href="{{ route('cycles.index') }}" class="text-xs font-black text-purple-900 hover:underline">
                    ← Retour
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">



            <!-- En-tête Cycle -->
            <div class="bg-white shadow-xl rounded-3xl overflow-hidden border border-slate-200/80">
                <div class="p-8 bg-gradient-to-r from-purple-950 via-purple-900 to-indigo-950 text-white flex flex-wrap items-center justify-between gap-6">
                    <div class="flex items-center gap-6">
                        <div class="w-16 h-16 rounded-2xl bg-amber-400/20 border-2 border-amber-400/40 flex items-center justify-center text-3xl">
                            {{ $cycle->iconEmoji() }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black uppercase tracking-widest px-2.5 py-0.5 rounded-full {{ $colorClass }} text-white">
                                    {{ $cycle->code }}
                                </span>
                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-white/15 text-purple-100">
                                    {{ $cycle->isSemesterBased() ? 'Semestres · /20' : 'Trimestres · /10' }}
                                </span>
                                @if ($cycle->formattedSchedule())
                                    <span class="text-xs text-purple-200 font-semibold">🕒 {{ $cycle->formattedSchedule() }}</span>
                                @endif
                            </div>
                            <h1 class="text-3xl font-black text-white mt-1">{{ $cycle->name }}</h1>
                            @if ($cycle->description)
                                <p class="text-purple-200 text-sm mt-1">{{ $cycle->description }}</p>
                            @endif
                            <p class="text-purple-300 text-xs mt-1">👕 T-shirt : {{ $cycle->uniform_tshirt_color ?: 'Non définie' }}</p>
                        </div>
                    </div>
                    @if($activeYear ?? null)
                        <span class="px-3.5 py-1.5 rounded-full text-xs font-black bg-white/15 text-white border border-white/20">
                            {{ \App\Models\AcademicYear::isViewingArchive() ? '📂 Année consultée (Archive)' : '📅 Année active' }} : {{ $activeYear->name }}
                        </span>
                    @endif
                </div>

                <!-- Niveaux rattachés -->
                <div class="p-8" x-data="{
                    showForm: false,
                    editModalOpen: false,
                    editUrl: '',
                    editCode: '',
                    editName: '',
                    editDescription: '',
                    openEditLevel(url, code, name, description) {
                        this.editUrl = url;
                        this.editCode = code;
                        this.editName = name;
                        this.editDescription = description || '';
                        this.editModalOpen = true;
                    }
                }">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-sm font-black text-slate-900 uppercase tracking-widest">
                            📚 Niveaux du Cycle ({{ $cycle->levels->count() }})
                        </h3>
                        <div class="flex gap-2">
                            <button type="button" x-show="!showForm" @click="showForm = true"
                                    class="px-3 py-1.5 text-xs font-bold bg-purple-100 text-purple-900 rounded-lg hover:bg-purple-200 transition">
                                ➕ Ajouter un niveau
                            </button>
                            <button type="button" x-show="showForm" @click="showForm = false"
                                    class="px-3 py-1.5 text-xs font-bold bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                                ✕ Annuler
                            </button>
                        </div>
                    </div>

                    <!-- Formulaire ajout niveau -->
                    <div x-show="showForm" class="mb-6 p-4 bg-purple-50 rounded-2xl border border-purple-200" style="display:none">
                        <form method="POST" action="{{ route('cycles.levels.store', $cycle) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Code</label>
                                <input type="text" name="code" required placeholder="6EME"
                                       class="w-full text-xs font-bold border-purple-300 rounded-lg px-2 py-1.5 uppercase" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Nom</label>
                                <input type="text" name="name" required placeholder="Sixième"
                                       class="w-full text-xs font-bold border-purple-300 rounded-lg px-2 py-1.5" />
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="px-4 py-1.5 text-xs font-bold bg-purple-900 text-white rounded-lg hover:bg-purple-800">
                                    💾 Ajouter
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @forelse ($cycle->levels as $level)
                            @php
                                $totalClassesCount = (int) ($level->total_classes_count ?? $level->classes->count());
                                $coefficientsCount = (int) ($level->coefficients_count ?? $level->coefficients->count());
                                $teachersCount = (int) ($level->teachers_count ?? 0);
                                $feeStructuresCount = (int) ($level->fee_structures_count ?? 0);
                                $canDeleteLevel = $totalClassesCount === 0 && $coefficientsCount === 0 && $teachersCount === 0 && $feeStructuresCount === 0;
                            @endphp
                            <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-purple-50/50 hover:border-purple-200 transition relative group flex flex-col justify-between">
                                <div>
                                    <div class="flex justify-between items-start mb-1">
                                        <a href="{{ route('cycles.levels.show', [$cycle, $level]) }}" class="font-black text-slate-900 text-sm hover:text-purple-900 transition">
                                            {{ $level->name }}
                                        </a>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-900 uppercase">
                                            {{ $level->code }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1 font-semibold">
                                        {{ $level->classes->count() }} classe(s) &bull;
                                        {{ $level->classes->sum('enrollments_count') }} élèves
                                    </div>
                                    <div class="mt-3 flex flex-wrap gap-1">
                                        @foreach ($level->classes as $class)
                                            <a href="{{ route('classes.show', $class) }}" class="px-2 py-0.5 text-[10px] font-bold bg-purple-100 hover:bg-purple-200 text-purple-900 rounded-full transition">{{ $class->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2">
                                    <a href="{{ route('cycles.levels.show', [$cycle, $level]) }}"
                                       class="text-xs font-bold text-purple-900 hover:text-purple-700 flex items-center gap-1">
                                        <span>⚖️ Matières & Coeffs →</span>
                                    </a>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openEditLevel('{{ route('cycles.levels.update', [$cycle, $level]) }}', @js($level->code), @js($level->name), @js($level->description))"
                                                class="flex items-center gap-1 text-xs font-bold px-2 py-1 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 transition"
                                                title="Modifier le niveau">
                                            ✏️ Modifier
                                        </button>
                                        @if($canDeleteLevel)
                                            <form method="POST" action="{{ route('cycles.levels.destroy', [$cycle, $level]) }}" onsubmit="return confirm('Supprimer ce niveau ?')">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                        class="flex items-center gap-1 text-xs font-bold px-2 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition"
                                                        title="Supprimer le niveau">
                                                    🗑️ Supprimer
                                                </button>
                                            </form>
                                        @else
                                            @php
                                                if ($totalClassesCount > 0) {
                                                    $levelBlockedReason = 'ce niveau contient '.$totalClassesCount.' classe(s)';
                                                } elseif ($coefficientsCount > 0) {
                                                    $levelBlockedReason = $coefficientsCount.' coefficient(s) y sont associés';
                                                } elseif ($teachersCount > 0) {
                                                    $levelBlockedReason = $teachersCount.' enseignant(s) y sont rattachés';
                                                } else {
                                                    $levelBlockedReason = $feeStructuresCount.' grille(s) tarifaire(s) y sont associées';
                                                }
                                            @endphp
                                            <button type="button" disabled
                                                    title="Impossible de supprimer : {{ $levelBlockedReason }}"
                                                    class="flex items-center gap-1 text-xs font-bold px-2 py-1 rounded-lg bg-slate-100 text-slate-400 cursor-not-allowed">
                                                🗑️ Supprimer
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full text-center py-8 text-sm text-slate-400 italic">
                                Aucun niveau défini pour ce cycle.
                            </div>
                        @endforelse
                    </div>

                    <!-- Modale de modification de niveau -->
                    <template x-teleport="body">
                        <div x-show="editModalOpen" style="display: none;"
                             class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs">
                            <div @click.away="editModalOpen = false"
                                 class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden text-left my-auto">
                                <div class="p-5 bg-gradient-to-r from-purple-950 to-indigo-950 text-white flex items-center justify-between">
                                    <div>
                                        <h3 class="text-sm font-black uppercase tracking-wider">✏️ Modifier le Niveau</h3>
                                        <p class="text-xs text-purple-200 font-semibold">Cycle : {{ $cycle->name }}</p>
                                    </div>
                                    <button type="button" @click="editModalOpen = false" class="text-white/80 hover:text-white text-lg font-black p-1">✕</button>
                                </div>
                                <form method="POST" :action="editUrl" class="p-6 space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">Code</label>
                                        <input type="text" name="code" x-model="editCode" required
                                               class="w-full text-sm font-bold border-purple-300 rounded-xl uppercase" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">Nom du Niveau</label>
                                        <input type="text" name="name" x-model="editName" required
                                               class="w-full text-sm font-bold border-purple-300 rounded-xl" />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">Description (optionnel)</label>
                                        <textarea name="description" x-model="editDescription" rows="2"
                                                  class="w-full text-xs border-purple-300 rounded-xl"></textarea>
                                    </div>
                                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                                        <button type="button" @click="editModalOpen = false"
                                                class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                                            Annuler
                                        </button>
                                        <button type="submit"
                                                class="px-4 py-2 text-xs font-black bg-purple-900 hover:bg-purple-800 text-white rounded-xl transition shadow-sm">
                                            💾 Enregistrer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
