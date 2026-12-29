<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div>
                <h2 class="font-black text-2xl text-purple-950 leading-tight flex items-center gap-2">
                    <span>👨‍👩‍👧‍👦</span>
                    <span>Espace Parents — Suivi Scolaire</span>
                </h2>
                <p class="text-xs text-slate-500 font-semibold mt-0.5">
                    Consultation officielle en direct des résultats, présences, factures et annonces de vos enfants
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs">
                    👑 Année active : {{ $activeYear?->name ?? '2026-2027' }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-b from-slate-50 via-purple-50/20 to-slate-100 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 animate-fade-in-up">

            {{-- 1. Bannière Institutionnelle Officielle --}}
            <div class="bg-gradient-to-r from-purple-950 via-purple-900 to-indigo-950 text-white rounded-3xl p-6 shadow-xl border border-purple-800/40 flex flex-wrap justify-between items-center gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-400 to-purple-600 flex items-center justify-center text-2xl shadow-lg ring-2 ring-amber-400/40">
                        👑
                    </div>
                    <div>
                        <div class="text-xs font-black text-amber-400 uppercase tracking-widest">Complexe Scolaire Privé</div>
                        <div class="text-xl font-black text-white">LES ROIS DU SAHEL</div>
                    </div>
                </div>
                <div class="px-4 py-1.5 bg-amber-400/20 border border-amber-400/40 rounded-full text-xs font-black text-amber-300 tracking-widest uppercase">
                    DISCIPLINE • TRAVAIL • SUCCÈS
                </div>
            </div>

            {{-- 2. Sélecteur Multi-Enfants (si plus d'un enfant) --}}
            @if ($children->count() > 1)
                <div class="bg-white p-4 rounded-3xl shadow-sm border border-slate-200/80">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
                            <span>👨‍👧‍👦</span>
                            <span>Mes enfants scolarisés ({{ $children->count() }}) :</span>
                        </span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($children as $child)
                                @php
                                    $isSelected = $selectedStudent?->id == $child->id;
                                    $childClass = $child->enrollments->first()?->schoolClass?->name ?? 'Classe';
                                @endphp
                                <a href="{{ route('portal.parent', ['student_id' => $child->id]) }}"
                                    class="px-4 py-2 rounded-2xl text-xs font-black transition-all duration-300 flex items-center gap-2 {{ $isSelected ? 'bg-gradient-to-r from-amber-500 via-purple-700 to-purple-800 text-white shadow-md ring-2 ring-amber-400/50 scale-102' : 'bg-slate-100 text-slate-700 hover:bg-purple-50 hover:text-purple-900 border border-slate-200/70' }}">
                                    <span>🎓</span>
                                    <span>{{ $child->first_name }} {{ $child->last_name }}</span>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full {{ $isSelected ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $childClass }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($selectedStudent)
                @php
                    $enrollment = $selectedStudent->enrollments->first();
                    $schoolClass = $enrollment?->schoolClass;
                    $level = $schoolClass?->level;
                    $cycle = $level?->cycle;
                @endphp

                {{-- 3. Carte d'Identité & KPIs Clés de l'Élève (Aligné Mobile) --}}
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-6">

                    {{-- En-tête de l'enfant --}}
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-purple-900 to-indigo-950 text-amber-400 font-black text-2xl flex items-center justify-center flex-shrink-0 shadow-md ring-2 ring-amber-400/40">
                                {{ mb_substr($selectedStudent->first_name, 0, 1) }}{{ mb_substr($selectedStudent->last_name, 0, 1) }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="text-2xl font-black text-slate-900">
                                        {{ $selectedStudent->first_name }} {{ $selectedStudent->last_name }}
                                    </h3>
                                    {{-- Badge Présence du Jour (comme sur mobile) --}}
                                    @if ($kpis['present_today'])
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Présent(e) aujourd'hui
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs">
                                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                            Absent(e) aujourd'hui
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-3 mt-1.5 text-xs text-slate-500 font-semibold">
                                    <span class="font-mono font-black text-purple-900 bg-purple-50 px-2 py-0.5 rounded-md border border-purple-100">
                                        Matricule : {{ $selectedStudent->matricule }}
                                    </span>
                                    <span>•</span>
                                    <span>Classe : <strong class="text-slate-800">{{ $schoolClass?->name ?? 'Non assignée' }}</strong></span>
                                    <span>•</span>
                                    <span>Cycle : <strong class="text-slate-800">{{ $cycle?->name ?? 'Général' }}</strong></span>
                                </div>
                            </div>
                        </div>

                        {{-- Bouton d'action rapide WhatsApp avec l'école --}}
                        @php
                            $cleanPhone = preg_replace('/\D/', '', $schoolWhatsApp);
                            $waText = urlencode("Bonjour CSP Les Rois du Sahel, je vous contacte au sujet de mon enfant {$selectedStudent->first_name} {$selectedStudent->last_name} ({$schoolClass?->name}).");
                        @endphp
                        <div class="flex items-center gap-2">
                            <a href="https://wa.me/{{ $cleanPhone }}?text={{ $waText }}" target="_blank"
                                class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition-all shadow-md flex items-center gap-2">
                                <span>💬</span>
                                <span>Contacter l'école (WhatsApp)</span>
                            </a>
                            <a href="tel:{{ $schoolPhone }}"
                                class="p-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition shadow-xs"
                                title="Appeler la direction : {{ $schoolPhone }}">
                                📞
                            </a>
                        </div>
                    </div>

                    {{-- Grille des 4 Métriques Clés (Identique au Dashboard Mobile) --}}
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        {{-- 1. Moyenne Générale --}}
                        <div class="p-4 rounded-2xl bg-purple-50/70 border border-purple-100 flex flex-col justify-between">
                            <div class="text-[11px] font-black text-purple-900 uppercase tracking-wider flex items-center gap-1.5">
                                <span>📊</span>
                                <span>Moyenne</span>
                            </div>
                            <div class="mt-2">
                                <div class="text-2xl font-black text-purple-950 font-mono">
                                    {{ $kpis['average_short'] }}
                                    <span class="text-xs text-purple-600 font-bold">/{{ $kpis['scale'] }}</span>
                                </div>
                                <div class="text-[10px] text-purple-700 font-bold mt-0.5">
                                    {{ $kpis['average_formatted'] }}
                                </div>
                            </div>
                        </div>

                        {{-- 2. Présences & Absences --}}
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col justify-between">
                            <div class="text-[11px] font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <span>✔️</span>
                                <span>Assiduité</span>
                            </div>
                            <div class="mt-2">
                                <div class="text-2xl font-black {{ $kpis['absences_count'] > 0 ? 'text-rose-700' : 'text-emerald-700' }} font-mono">
                                    {{ $kpis['absences_count'] }}
                                    <span class="text-xs text-slate-500 font-bold">abs.</span>
                                </div>
                                <div class="text-[10px] text-slate-500 font-semibold mt-0.5">
                                    {{ $kpis['lates_count'] }} retard(s) signalé(s)
                                </div>
                            </div>
                        </div>

                        {{-- 3. Évaluations / Devoirs notés --}}
                        <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/70 flex flex-col justify-between">
                            <div class="text-[11px] font-black text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                                <span>📝</span>
                                <span>Évaluations</span>
                            </div>
                            <div class="mt-2">
                                <div class="text-2xl font-black text-amber-950 font-mono">
                                    {{ $kpis['evaluations_count'] }}
                                </div>
                                <div class="text-[10px] text-amber-800 font-bold mt-0.5">
                                    Devoirs & notes saisis
                                </div>
                            </div>
                        </div>

                        {{-- 4. Situation Frais de Scolarité --}}
                        <div class="p-4 rounded-2xl {{ $kpis['is_paid'] ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200' }} border flex flex-col justify-between">
                            <div class="text-[11px] font-black {{ $kpis['is_paid'] ? 'text-emerald-900' : 'text-rose-900' }} uppercase tracking-wider flex items-center gap-1.5">
                                <span>💳</span>
                                <span>Scolarité</span>
                            </div>
                            <div class="mt-2">
                                @if ($kpis['is_paid'])
                                    <div class="text-lg font-black text-emerald-800">
                                        À jour ✅
                                    </div>
                                    <div class="text-[10px] text-emerald-700 font-bold mt-0.5">
                                        Frais soldés
                                    </div>
                                @else
                                    <div class="text-lg font-black text-rose-800 font-mono">
                                        {{ number_format($kpis['unpaid_fcfa'], 0, ',', ' ') }} <span class="text-xs">F</span>
                                    </div>
                                    <div class="text-[10px] text-rose-700 font-bold mt-0.5">
                                        Solde restant à payer
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 4. Bannière d'Annonces & Vie Scolaire (comme sur mobile) --}}
                    <div class="p-4 rounded-2xl bg-gradient-to-r from-purple-900 via-indigo-900 to-purple-950 text-white flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-md">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">📢</span>
                            <div>
                                <h4 class="text-xs font-black text-amber-300 uppercase tracking-wider">
                                    Réunions de parents & Annonces de l'établissement
                                </h4>
                                <p class="text-xs text-purple-100 font-semibold mt-0.5">
                                    @if ($kpis['is_paid'])
                                        Vous serez informé en direct des réunions pédagogiques, examens et publication des bulletins de {{ $selectedStudent->first_name }}.
                                    @else
                                        Rappel administratif : Solde de scolarité de {{ number_format($kpis['unpaid_fcfa'], 0, ',', ' ') }} FCFA pour {{ $selectedStudent->first_name }}. Merci de régulariser auprès de la caisse.
                                    @endif
                                </p>
                            </div>
                        </div>
                        {{-- Lien vers l'onglet messagerie --}}
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('switch-to-messages'))"
                            class="px-3.5 py-1.5 rounded-xl bg-amber-400 text-purple-950 font-black text-xs hover:bg-amber-300 transition whitespace-nowrap shadow-xs flex items-center gap-1.5">
                            @if ($kpis['unread_count'] > 0)
                                <span class="w-4 h-4 rounded-full bg-rose-600 text-white text-[9px] font-black flex items-center justify-center">{{ $kpis['unread_count'] }}</span>
                            @endif
                            Écrire au Secrétariat →
                        </button>
                    </div>

                </div>

                {{-- 5. Système d'Onglets Thématiques (100% aligné avec les 4 modules du mobile) --}}
                <div x-data="{ activeTab: 'bulletins' }" x-on:switch-to-messages.window="activeTab = 'messages'" class="space-y-6">

                    {{-- Barre de navigation des onglets --}}
                    <div class="bg-white p-2 rounded-2xl shadow-sm border border-slate-200/80 flex flex-wrap gap-2">
                        <button type="button" @click="activeTab = 'bulletins'"
                            :class="activeTab === 'bulletins' ? 'bg-purple-950 text-white shadow-md' : 'text-slate-600 hover:text-purple-950 hover:bg-purple-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2">
                            <span>📄</span>
                            <span>Bulletins Trimestriels ({{ $reportCards->count() }})</span>
                        </button>

                        <button type="button" @click="activeTab = 'grades'"
                            :class="activeTab === 'grades' ? 'bg-purple-950 text-white shadow-md' : 'text-slate-600 hover:text-purple-950 hover:bg-purple-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2">
                            <span>📝</span>
                            <span>Notes & Devoirs Récents ({{ $grades->count() }})</span>
                        </button>

                        <button type="button" @click="activeTab = 'attendances'"
                            :class="activeTab === 'attendances' ? 'bg-purple-950 text-white shadow-md' : 'text-slate-600 hover:text-purple-950 hover:bg-purple-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2">
                            <span>✔️</span>
                            <span>Présences & Retards ({{ $attendances->count() }})</span>
                        </button>

                        <button type="button" @click="activeTab = 'finances'"
                            :class="activeTab === 'finances' ? 'bg-purple-950 text-white shadow-md' : 'text-slate-600 hover:text-purple-950 hover:bg-purple-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2">
                            <span>💳</span>
                            <span>Factures & Paiements ({{ $invoices->count() }})</span>
                        </button>

                        <button type="button" @click="activeTab = 'messages'"
                            :class="activeTab === 'messages' ? 'bg-purple-950 text-white shadow-md' : 'text-slate-600 hover:text-purple-950 hover:bg-purple-50'"
                            class="px-4 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2 relative">
                            <span>💬</span>
                            <span>Messagerie ({{ $kpis['messages_count'] }})</span>
                            @if ($kpis['unread_count'] > 0)
                                <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] font-black flex items-center justify-center">
                                    {{ $kpis['unread_count'] }}
                                </span>
                            @endif
                        </button>
                    </div>

                    {{-- ── ONGLET 1 : BULLETINS OFFICIELS ───────────────────────────────── --}}
                    <div x-show="activeTab === 'bulletins'" x-cloak class="space-y-4">
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <span>📜</span>
                                        <span>Bulletins Trimestriels Officiels</span>
                                    </h4>
                                    <p class="text-xs text-slate-400 font-semibold mt-0.5">
                                        Générés et validés par la Direction du CSP Les Rois du Sahel
                                    </p>
                                </div>
                                <span class="text-xs text-purple-900 font-black bg-purple-50 border border-purple-200 px-3 py-1 rounded-full">
                                    {{ $reportCards->count() }} disponible(s)
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @forelse ($reportCards as $rc)
                                    @php $avg = (float) $rc->general_average; @endphp
                                    <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-white hover:border-purple-300 hover:shadow-md transition-all space-y-3">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h5 class="font-black text-slate-900 text-sm">{{ $rc->period->name }}</h5>
                                                <p class="text-xs text-slate-500 font-semibold">{{ $rc->schoolClass->name }}</p>
                                            </div>
                                            @if ($rc->rank)
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-400 text-purple-950">
                                                    Rang : {{ $rc->rank }}<sup>{{ $rc->rank === 1 ? 'er' : 'ème' }}</sup>/{{ $rc->total_students }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex items-baseline justify-between pt-2 border-t border-slate-200/70">
                                            @php $rcScale = ($rc->period?->type === 'TRIMESTRE' || ($isTrimesterBased ?? false)) ? 10 : 20; @endphp
                                            <span class="text-xs font-extrabold text-slate-600">Moyenne Générale :</span>
                                            <span class="text-xl font-black font-mono {{ $avg >= ($rcScale / 2) ? 'text-emerald-700' : 'text-rose-700' }}">
                                                {{ number_format($avg, 2, ',', ' ') }} / {{ $rcScale }}
                                            </span>
                                        </div>

                                        @if ($rc->appreciation_label)
                                            <div class="text-xs text-slate-600 font-semibold italic bg-white p-2 rounded-xl border border-slate-100">
                                                « {{ $rc->appreciation_label }} »
                                            </div>
                                        @endif

                                        <div class="flex items-center gap-2 pt-2">
                                            <a href="{{ route('report-cards.show', $rc) }}"
                                                class="flex-1 text-center py-2 bg-purple-950 hover:bg-purple-900 text-white text-xs font-black rounded-xl transition shadow-xs">
                                                Consulter →
                                            </a>
                                            <a href="{{ route('report-cards.pdf', $rc) }}"
                                                class="px-3 py-2 bg-amber-400 hover:bg-amber-300 text-purple-950 text-xs font-black rounded-xl transition shadow-xs flex items-center gap-1"
                                                title="Télécharger en PDF">
                                                <span>📥</span>
                                                <span>PDF</span>
                                            </a>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full py-12 text-center text-slate-400 italic bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                        <span class="text-3xl block mb-2">📜</span>
                                        Aucun bulletin officiel n'a encore été publié pour cette année scolaire.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- ── ONGLET 2 : NOTES & DEVOIRS RÉCENTS ────────────────────────────── --}}
                    <div x-show="activeTab === 'grades'" x-cloak class="space-y-4">
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <span>📝</span>
                                        <span>Notes des Devoirs & Interrogations Continues</span>
                                    </h4>
                                    <p class="text-xs text-slate-400 font-semibold mt-0.5">
                                        Dernières évaluations enregistrées par les enseignants
                                    </p>
                                </div>
                                <span class="text-xs text-slate-500 font-bold">
                                    {{ $grades->count() }} devoir(s) noté(s)
                                </span>
                            </div>

                            @if ($grades->isNotEmpty())
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-200 text-slate-400 font-black uppercase tracking-wider text-[10px]">
                                                <th class="py-3 px-3">Date</th>
                                                <th class="py-3 px-3">Matière</th>
                                                <th class="py-3 px-3">Type</th>
                                                <th class="py-3 px-3">Titre du devoir</th>
                                                <th class="py-3 px-3">Coef.</th>
                                                <th class="py-3 px-3 text-right">Note obtenue</th>
                                                <th class="py-3 px-3">Enseignant</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($grades as $grade)
                                                @php
                                                    $eval = $grade->evaluation;
                                                    $score = $grade->score;
                                                    $max = $eval?->max_score ?? 20;
                                                    $isGood = $score !== null && ($score / $max) >= 0.5;
                                                @endphp
                                                <tr class="hover:bg-purple-50/40 transition">
                                                    <td class="py-3 px-3 text-slate-500 font-semibold whitespace-nowrap">
                                                        {{ $eval?->evaluation_date ? \Carbon\Carbon::parse($eval->evaluation_date)->format('d/m/Y') : '–' }}
                                                    </td>
                                                    <td class="py-3 px-3 font-black text-slate-900">
                                                        {{ $eval?->subject?->name ?? 'Matière' }}
                                                    </td>
                                                    <td class="py-3 px-3">
                                                        <span class="px-2 py-0.5 rounded-md font-black text-[10px] {{ $eval?->type === 'COMPOSITION' ? 'bg-purple-100 text-purple-900' : 'bg-slate-100 text-slate-700' }}">
                                                            {{ $eval?->type ?? 'DEVOIR' }}
                                                        </span>
                                                    </td>
                                                    <td class="py-3 px-3 font-semibold text-slate-700">
                                                        {{ $eval?->title ?? 'Évaluation' }}
                                                    </td>
                                                    <td class="py-3 px-3 font-mono font-bold text-slate-500">
                                                        ×{{ $eval?->coefficient ?? 1 }}
                                                    </td>
                                                    <td class="py-3 px-3 text-right font-mono font-black text-sm {{ $isGood ? 'text-emerald-700' : 'text-rose-700' }}">
                                                        @if ($grade->is_absent)
                                                            <span class="text-rose-600 text-xs font-bold">ABSENT</span>
                                                        @elseif ($score !== null)
                                                            {{ number_format((float)$score, 2, ',', ' ') }} / {{ $max }}
                                                        @else
                                                            <span class="text-slate-400">N/A</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-3 px-3 text-slate-500 font-semibold whitespace-nowrap">
                                                        👨‍🏫 {{ $eval?->teacher?->user?->name ?? 'Enseignant' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="py-12 text-center text-slate-400 italic bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                    <span class="text-3xl block mb-2">📝</span>
                                    Aucune note de devoir n'a encore été saisie pour cet élève.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ── ONGLET 3 : PRÉSENCES & ASSIDUITÉ ──────────────────────────────── --}}
                    <div x-show="activeTab === 'attendances'" x-cloak class="space-y-4">
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <span>✔️</span>
                                        <span>Feuille d'Assiduité & Historique des Présences</span>
                                    </h4>
                                    <p class="text-xs text-slate-400 font-semibold mt-0.5">
                                        Pointage quotidien effectué lors des appels en classe
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ $kpis['absences_count'] }} absence(s)
                                    </span>
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $kpis['lates_count'] }} retard(s)
                                    </span>
                                </div>
                            </div>

                            @if ($attendances->isNotEmpty())
                                <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
                                    @foreach ($attendances as $att)
                                        <div class="flex justify-between items-center p-3.5 rounded-2xl bg-slate-50 text-xs border border-slate-100 hover:border-purple-200 transition">
                                            <div class="space-y-0.5">
                                                <div class="font-black text-slate-900">
                                                    {{ $att->attendance_date ? \Carbon\Carbon::parse($att->attendance_date)->format('d/m/Y') : '–' }}
                                                    @if ($att->session)
                                                        <span class="text-slate-400 font-semibold">• Séance : {{ $att->session }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-slate-500 font-semibold">
                                                    {{ $att->subject?->name ?? 'Appel général en classe' }}
                                                    @if ($att->reason)
                                                        — <span class="italic text-slate-600">{{ $att->reason }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <span class="px-3 py-1 rounded-full font-black text-xs
                                                {{ $att->status === 'PRESENT' ? 'bg-emerald-100 text-emerald-800' : ($att->status === 'ABSENT' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                                {{ $att->status }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="py-12 text-center text-slate-400 italic bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                    <span class="text-3xl block mb-2">🎉</span>
                                    Excellente assiduité ! Aucun incident de présence n'est enregistré.
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ── ONGLET 4 : FINANCES & PAIEMENTS ───────────────────────────────── --}}
                    <div x-show="activeTab === 'finances'" x-cloak class="space-y-4">
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-6">
                            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <span>💳</span>
                                        <span>Situation Financière & Reçus de Scolarité</span>
                                    </h4>
                                    <p class="text-xs text-slate-400 font-semibold mt-0.5">
                                        Détail des factures et règlements effectués pour l'année en cours
                                    </p>
                                </div>
                                <span class="text-xs font-black px-3 py-1 rounded-full {{ $kpis['is_paid'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $kpis['is_paid'] ? 'Scolarité à jour' : 'Reste : ' . number_format($kpis['unpaid_fcfa'], 0, ',', ' ') . ' FCFA' }}
                                </span>
                            </div>

                            {{-- Bilan chiffré des finances --}}
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                                    <span class="text-[11px] font-black text-slate-500 uppercase">Total Dû</span>
                                    <div class="text-2xl font-black text-slate-900 font-mono mt-1">
                                        {{ number_format($kpis['total_due'], 0, ',', ' ') }} <span class="text-xs">FCFA</span>
                                    </div>
                                </div>
                                <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                                    <span class="text-[11px] font-black text-emerald-800 uppercase">Total Payé</span>
                                    <div class="text-2xl font-black text-emerald-900 font-mono mt-1">
                                        {{ number_format($kpis['total_paid'], 0, ',', ' ') }} <span class="text-xs">FCFA</span>
                                    </div>
                                </div>
                                <div class="p-4 rounded-2xl {{ $kpis['is_paid'] ? 'bg-slate-50 border-slate-200' : 'bg-rose-50/80 border-rose-200' }}">
                                    <span class="text-[11px] font-black {{ $kpis['is_paid'] ? 'text-slate-500' : 'text-rose-800' }} uppercase">Reste à payer</span>
                                    <div class="text-2xl font-black {{ $kpis['is_paid'] ? 'text-slate-400' : 'text-rose-900' }} font-mono mt-1">
                                        {{ number_format($kpis['unpaid_fcfa'], 0, ',', ' ') }} <span class="text-xs">FCFA</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Liste des factures --}}
                            <div class="space-y-3">
                                <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider">Factures & Échéances :</h5>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @forelse ($invoices as $inv)
                                        @php $rem = (float)$inv->amount_due - (float)$inv->amount_paid; @endphp
                                        <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 space-y-3">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="text-sm font-black text-slate-900">{{ $inv->feeType->name }}</div>
                                                    <div class="text-xs text-purple-900 font-mono font-bold">{{ $inv->invoice_number }}</div>
                                                </div>
                                                <span class="px-2.5 py-0.5 text-xs font-black rounded-full
                                                    {{ $inv->status === 'PAYEE' ? 'bg-emerald-100 text-emerald-800' : ($inv->status === 'PARTIELLE' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                                    {{ $inv->status }}
                                                </span>
                                            </div>
                                            <div class="flex justify-between text-xs pt-2 border-t border-slate-200/70 font-semibold">
                                                <span class="text-slate-600">Dû : <strong>{{ number_format($inv->amount_due, 0, ',', ' ') }} FCFA</strong></span>
                                                <span class="{{ $rem > 0 ? 'text-rose-600 font-black' : 'text-emerald-600 font-black' }}">
                                                    Reste : {{ number_format(max(0, $rem), 0, ',', ' ') }} FCFA
                                                </span>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400 italic py-4 col-span-full">Aucune facture enregistrée pour cet élève.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Historique des reçus de paiement --}}
                            @if ($payments->isNotEmpty())
                                <div class="space-y-3 pt-4 border-t border-slate-100">
                                    <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider">Historique des Règlements Encaissés :</h5>
                                    <div class="space-y-2">
                                        @foreach ($payments as $pmt)
                                            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                                                <div class="flex items-center gap-3">
                                                    <span class="text-base">🧾</span>
                                                    <div>
                                                        <div class="font-black text-slate-900">Reçu N° {{ $pmt->receipt_number ?? ('REC-' . $pmt->id) }}</div>
                                                        <div class="text-[11px] text-slate-500 font-semibold">
                                                            {{ $pmt->payment_date ? \Carbon\Carbon::parse($pmt->payment_date)->format('d/m/Y') : '–' }}
                                                            • Mode : {{ $pmt->payment_method ?? 'ESPECES' }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm font-black text-emerald-700 font-mono">
                                                        +{{ number_format($pmt->amount, 0, ',', ' ') }} FCFA
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>

                    {{-- ── ONGLET 5 : MESSAGERIE INTERNE ─────────────────────────────────── --}}
                    <div x-show="activeTab === 'messages'" x-cloak class="space-y-4">
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6 space-y-4">

                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <span>💬</span>
                                        <span>Messagerie — CSP Les Rois du Sahel</span>
                                        @if ($kpis['unread_count'] > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-black">
                                                {{ $kpis['unread_count'] }} non lu(s)
                                            </span>
                                        @endif
                                    </h4>
                                    <p class="text-xs text-slate-400 font-semibold mt-0.5">
                                        Messages de l'école concernant {{ $selectedStudent->first_name }} • Rappels automatiques inclus
                                    </p>
                                </div>
                                <a href="{{ route('messages.index') }}"
                                    class="px-4 py-2 rounded-xl bg-purple-950 hover:bg-purple-900 text-white font-black text-xs transition shadow-xs flex items-center gap-2">
                                    <span>✉️</span>
                                    <span>Écrire au secrétariat</span>
                                </a>
                            </div>

                            @if ($messages->isNotEmpty())
                                <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                                    @foreach ($messages as $msg)
                                        @php
                                            $isFromSchool = $msg->is_from_school || $msg->is_automated;
                                            $isUnread = ! $msg->is_read;
                                            $categoryColors = [
                                                'PAIEMENT'    => 'bg-rose-100 text-rose-800',
                                                'BULLETIN'    => 'bg-purple-100 text-purple-900',
                                                'ABSENCE'     => 'bg-amber-100 text-amber-800',
                                                'ANNONCE'     => 'bg-indigo-100 text-indigo-800',
                                                'CONVOCATION' => 'bg-orange-100 text-orange-800',
                                            ];
                                            $catClass = $categoryColors[$msg->category] ?? 'bg-slate-100 text-slate-700';
                                        @endphp
                                        <div class="flex gap-3 p-4 rounded-2xl transition
                                            {{ $isUnread ? 'bg-purple-50/70 border border-purple-200/80' : 'bg-slate-50 border border-slate-100' }}
                                            hover:border-purple-300">
                                            <div class="flex-shrink-0 w-9 h-9 rounded-xl flex items-center justify-center text-base
                                                {{ $isFromSchool ? 'bg-gradient-to-tr from-purple-900 to-indigo-900 text-amber-400' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $isFromSchool ? '🏫' : '👨‍👧' }}
                                            </div>

                                            <div class="flex-1 min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-black text-slate-900">
                                                            {{ $isFromSchool ? ($msg->sender?->name ?? 'Administration') : 'Vous' }}
                                                        </span>
                                                        @if ($msg->category)
                                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black {{ $catClass }}">
                                                                {{ $msg->category }}
                                                            </span>
                                                        @endif
                                                        @if ($msg->is_automated)
                                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-500">AUTO</span>
                                                        @endif
                                                        @if ($isUnread)
                                                            <span class="w-2 h-2 rounded-full bg-rose-500 flex-shrink-0"></span>
                                                        @endif
                                                    </div>
                                                    <span class="text-[11px] text-slate-400 font-semibold whitespace-nowrap">
                                                        {{ $msg->created_at->diffForHumans() }}
                                                    </span>
                                                </div>

                                                @if ($msg->subject)
                                                    <div class="text-xs font-black text-slate-800">{{ $msg->subject }}</div>
                                                @endif

                                                <p class="text-xs text-slate-600 font-semibold leading-relaxed line-clamp-3">
                                                    {{ $msg->body }}
                                                </p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @if ($messages->count() >= 30)
                                    <div class="text-center pt-2">
                                        <a href="{{ route('messages.index') }}"
                                            class="text-xs font-black text-purple-700 hover:text-purple-900 underline underline-offset-2">
                                            Voir tous les messages →
                                        </a>
                                    </div>
                                @endif
                            @else
                                <div class="py-16 text-center text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-3">
                                    <span class="text-4xl block">💬</span>
                                    <p class="text-sm font-semibold">Aucun message de l'école pour le moment.</p>
                                    <p class="text-xs text-slate-400">Les rappels, convocations et annonces apparaîtront ici.</p>
                                    <a href="{{ route('messages.index') }}"
                                        class="inline-flex items-center gap-2 mt-2 px-4 py-2 rounded-xl bg-purple-950 text-white text-xs font-black hover:bg-purple-900 transition shadow-xs">
                                        <span>✉️</span>
                                        <span>Envoyer un message au secrétariat</span>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>

            @else
                {{-- Cas où aucun élève n'est encore rattaché au compte --}}
                <div class="bg-white rounded-3xl p-12 text-center text-slate-500 border border-slate-200/80 shadow-sm space-y-4">
                    <span class="text-5xl block">👨‍👧‍👦</span>
                    <h3 class="text-xl font-black text-slate-900">Aucun élève n'est actuellement rattaché à votre compte parent</h3>
                    <p class="text-sm text-slate-400 max-w-md mx-auto">
                        Si votre enfant est déjà inscrit au Complexe Scolaire Les Rois du Sahel, veuillez contacter l'administration pour vérifier votre numéro de téléphone.
                    </p>
                    <div class="pt-2">
                        <a href="tel:{{ $schoolPhone }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-purple-950 text-white font-black text-xs shadow-md">
                            <span>📞</span>
                            <span>Appeler le secrétariat : {{ $schoolPhone }}</span>
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
