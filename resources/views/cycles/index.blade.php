@php
    $colorClasses = [
        'Violet' => 'bg-purple-600',
        'Jaune' => 'bg-amber-500',
        'Vert' => 'bg-green-600',
        'Bleu' => 'bg-blue-600',
        'Rouge' => 'bg-red-600',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <h2 class="font-black text-2xl text-purple-950 leading-tight">
                    🏛️ {{ __('Cycles d\'Enseignement & Niveaux Scolaires') }}
                </h2>
                @if($activeYear ?? null)
                    <span class="px-3 py-1 rounded-full text-xs font-black bg-purple-100 text-purple-900 border border-purple-200">
                        📅 {{ $activeYear->name }}
                    </span>
                @endif
            </div>
            <a href="{{ route('cycles.create') }}" class="px-4 py-2 text-xs font-black bg-purple-900 hover:bg-purple-800 text-white rounded-xl transition shadow-sm">
                ➕ Nouveau Cycle
            </a>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">



            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($cycles as $cycle)
                    @php
                        $colorClass = $colorClasses[$cycle->uniform_tshirt_color] ?? 'bg-slate-600';
                        $activeCycleClassesCount = (int) $cycle->levels->sum('active_classes_count');
                        $scheduleLabel = $cycle->formattedSchedule();
                    @endphp
                    <div class="bg-white shadow-xl rounded-3xl overflow-hidden border border-slate-200/80 flex flex-col justify-between {{ ! $cycle->is_active ? 'opacity-65' : '' }}">
                        <div>
                            <div class="p-6 border-b border-slate-100 flex justify-between items-start gap-4 bg-gradient-to-r from-slate-50 to-purple-50/40">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-black uppercase tracking-wider px-2.5 py-1 rounded-full text-white {{ $colorClass }}">
                                            {{ $cycle->code }}
                                        </span>
                                        <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-900">
                                            {{ $cycle->isSemesterBased() ? 'Semestres · /20' : 'Trimestres · /10' }}
                                        </span>
                                        @if(! $cycle->is_active)
                                            <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-200 text-slate-600">
                                                Inactif
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-xl font-black text-purple-950 mt-2 flex items-center gap-2">
                                        <span>{{ $cycle->iconEmoji() }}</span>
                                        <span>{{ $cycle->name }}</span>
                                    </h3>
                                </div>
                                <div class="text-right text-xs text-slate-500 space-y-1 shrink-0">
                                    <div><strong class="text-slate-700">Horaires :</strong> {{ $scheduleLabel ?? 'Non défini' }}</div>
                                    <div><strong class="text-slate-700">Tenue :</strong> {{ $cycle->uniform_tshirt_color ?: 'Non définie' }}</div>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-xs font-black text-slate-400 uppercase tracking-wider">
                                        Niveaux Scolaires Rattachés ({{ $cycle->levels->count() }})
                                    </h4>
                                    <span class="text-[11px] font-bold text-indigo-700">
                                        {{ $activeCycleClassesCount }} classe(s) active(s)
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    @forelse ($cycle->levels as $level)
                                        <a href="{{ route('cycles.levels.show', [$cycle, $level]) }}"
                                           class="flex justify-between items-center p-3 bg-slate-50 hover:bg-purple-50/70 rounded-2xl border border-slate-200/70 hover:border-purple-200 transition group">
                                            <div class="flex items-center gap-3">
                                                <span class="w-7 h-7 bg-white text-purple-900 border border-purple-200 text-xs rounded-full flex items-center justify-center shadow-2xs">
                                                    📘
                                                </span>
                                                <div>
                                                    <div class="font-bold text-slate-800 group-hover:text-purple-950 text-sm transition">{{ $level->name }}</div>
                                                    <div class="text-xs text-slate-400 font-semibold">Code : {{ $level->code }}</div>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold px-2.5 py-1 bg-indigo-50 text-indigo-700 rounded-lg border border-indigo-100">
                                                    {{ $level->active_classes_count ?? 0 }} classe(s)
                                                </span>
                                                <span class="text-xs font-black text-slate-300 group-hover:text-purple-700 transition">→</span>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="text-sm text-slate-400 italic py-4 text-center">Aucun niveau défini pour ce cycle.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="p-4 border-t border-slate-100 flex flex-wrap justify-end gap-2 bg-slate-50/60">
                            <a href="{{ route('cycles.show', $cycle) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                                👁️ Voir
                            </a>
                            <a href="{{ route('cycles.edit', $cycle) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                ✏️ Modifier
                            </a>
                            @if($cycle->is_active && $activeCycleClassesCount > 0)
                                <button type="button" disabled
                                        title="Impossible de désactiver : {{ $activeCycleClassesCount }} classe(s) active(s) pour l'année {{ $activeYear?->name }}"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 cursor-not-allowed">
                                    ⏸️ Désactiver
                                </button>
                            @else
                                <form method="POST" action="{{ route('cycles.toggle-active', $cycle) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl {{ $cycle->is_active ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} transition">
                                        {{ $cycle->is_active ? '⏸️ Désactiver' : '▶️ Activer' }}
                                    </button>
                                </form>
                            @endif
                            @if($cycle->levels->isEmpty())
                                <form method="POST" action="{{ route('cycles.destroy', $cycle) }}" class="inline" onsubmit="return confirm('Supprimer ce cycle ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-red-50 text-red-700 hover:bg-red-100 transition">
                                        🗑️ Supprimer
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled
                                        title="Impossible de supprimer : ce cycle contient {{ $cycle->levels->count() }} niveau(x)"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-400 cursor-not-allowed">
                                    🗑️ Supprimer
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

        </div>
    </div>
</x-app-layout>
