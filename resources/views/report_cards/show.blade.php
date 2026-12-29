<x-app-layout>
    @php
        $schoolClass = $reportCard->schoolClass;
        $cycle = $schoolClass?->level?->cycle;
        $isMaternelle = $schoolClass?->isMaternelle() ?? false;
        $isPrimaire = $schoolClass?->isPrimaire() ?? false;
        $isCollege = $schoolClass?->isCollege() ?? false;
        $isLycee = $schoolClass?->isLycee() ?? false;
        $isSemester = $schoolClass?->isSemesterBased() ?? false;

        $genAvg = (float) $reportCard->general_average;
        $rankFormatted = $reportCard->rank ? $reportCard->rank . ($reportCard->rank == 1 ? 'er' : 'e') : '—';

        $totalCoeff = $totals['total_coefficients'] ?? 0;
        $totalPoints = isset($totals['total_points']) ? number_format((float) $totals['total_points'], 2) : '0,00';
        $moyLit = isset($totals['literary_average']) && $totals['literary_average'] !== null ? number_format((float) $totals['literary_average'], 2) : '—';
        $moySci = isset($totals['scientific_average']) && $totals['scientific_average'] !== null ? number_format((float) $totals['scientific_average'], 2) : '—';

        $sem1 = isset($annualProgression['semester_1']) && $annualProgression['semester_1'] !== null ? number_format((float) $annualProgression['semester_1'], 2) : '—';
        $sem2 = isset($annualProgression['semester_2']) && $annualProgression['semester_2'] !== null ? number_format((float) $annualProgression['semester_2'], 2) : '—';
        $t1 = isset($annualProgression['trimester_1']) && $annualProgression['trimester_1'] !== null ? number_format((float) $annualProgression['trimester_1'], 2) : '—';
        $t2 = isset($annualProgression['trimester_2']) && $annualProgression['trimester_2'] !== null ? number_format((float) $annualProgression['trimester_2'], 2) : '—';
        $t3 = isset($annualProgression['trimester_3']) && $annualProgression['trimester_3'] !== null ? number_format((float) $annualProgression['trimester_3'], 2) : '—';
        $annuelle = isset($annualProgression['annual_average']) && $annualProgression['annual_average'] !== null ? number_format((float) $annualProgression['annual_average'], 2) : '—';

        $forteMoy = isset($classStats['max_average']) && $classStats['max_average'] !== null ? number_format((float) $classStats['max_average'], 2) : '—';
        $faibleMoy = isset($classStats['min_average']) && $classStats['min_average'] !== null ? number_format((float) $classStats['min_average'], 2) : '—';
        $moyClasse = isset($classStats['class_average']) && $classStats['class_average'] !== null ? number_format((float) $classStats['class_average'], 2) : '—';

        $conduiteChoice = $discipline['conduite'] ?? 'Bien';
        $honneurChoice = $discipline['tableau_honneur'] ?? 'Inscrit';
        $travailChoice = $discipline['travail'] ?? 'Remarques';

        $absJust = $attendance['justified_absences'] ?? 0;
        $absNonJust = $attendance['unjustified_absences'] ?? 0;
        $retards = $attendance['late_arrivals'] ?? 0;

        $isOutOfTen = $isMaternelle || $isPrimaire;
        $scaleMax = $isOutOfTen ? 10 : 20;
        $passingMark = $isOutOfTen ? 5.0 : 10.0;
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3 no-print">
            <h2 class="font-black text-xl text-purple-950 leading-tight flex items-center gap-2">
                📄 {{ __('Bulletin Officiel de Notes') }} — <span class="text-amber-600">{{ $reportCard->student->matricule }}</span>
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('report-cards.pdf', $reportCard) }}" target="_blank"
                   title="Exporter le bulletin sous forme de fichier PDF"
                   class="px-4 py-2 bg-purple-950 hover:bg-purple-900 text-white font-black rounded-xl text-xs shadow-md transition flex items-center gap-1.5">
                    📥 Exporter en PDF
                </a>
                <button onclick="window.print()" title="Lancer l'impression directe du bulletin"
                        class="px-4 py-2 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-purple-950 font-black rounded-xl text-xs shadow-md transition flex items-center gap-1.5 transform hover:scale-105">
                    🖨️ Imprimer
                </button>
                <a href="{{ route('report-cards.index', ['class_id' => $reportCard->class_id, 'period_id' => $reportCard->period_id]) }}"
                   class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    ← Liste
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 bg-slate-100 min-h-screen printable-area">
        <div class="w-full px-4 sm:px-6 lg:px-8">

            {{-- Official Paper Report Card (Strictly 1 Page A4 Format matching Receipt Style) --}}
            <div class="bg-white shadow-2xl rounded-2xl p-6 border border-slate-200 relative overflow-hidden receipt-card">

                {{-- Watermark background logo --}}
                <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none">
                    <img src="{{ asset('images/logo_roi.jpeg') }}" alt="Filigrane" class="w-80 h-80 object-cover rounded-full">
                </div>

                {{-- 1. Header Official Banner --}}
                <div class="flex items-center justify-between pb-4 border-b-2 border-purple-950/20 gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-16 h-16 rounded-full overflow-hidden bg-white ring-2 ring-amber-400 shadow-xs flex-shrink-0">
                            <img src="{{ asset('images/logo_roi.jpeg') }}" alt="Logo" class="w-full h-full object-cover">
                        </div>
                        <div>
                            <h1 class="font-black text-lg text-purple-950 tracking-wide uppercase leading-tight">
                                LES ROIS DU SAHEL
                            </h1>
                            <p class="text-[11px] font-extrabold text-amber-600 tracking-widest uppercase">
                                Complexe Scolaire Privé
                            </p>
                            <p class="text-[9px] text-slate-500 font-bold">
                                DISCIPLINE • TRAVAIL • SUCCÈS
                            </p>
                            <p class="text-[9px] text-slate-400">
                                Niamey, Niger &bull; Tél: +227 90 00 00 00 / 96 00 00 00
                            </p>
                        </div>
                    </div>

                    <div class="text-right bg-amber-50 px-4 py-2.5 rounded-xl border border-amber-200">
                        <span class="text-[9px] font-black text-amber-900 tracking-widest uppercase block mb-0.5">
                            BULLETIN OFFICIEL DE NOTES
                        </span>
                        <div class="text-sm font-black text-purple-950 font-mono">
                            BUL-{{ str_pad($reportCard->id, 4, '0', STR_PAD_LEFT) }}-{{ $reportCard->period->academicYear->name }}
                        </div>
                        <div class="text-[11px] font-bold text-slate-600">
                            Date: {{ now()->format('d/m/Y') }}
                        </div>
                        <div class="text-[11px] font-bold text-purple-900">
                            {{ $reportCard->period->name }} &bull; {{ $reportCard->period->academicYear->name }}
                        </div>
                    </div>
                </div>

                {{-- 2. Student & Class Info Grid (Style Reçu) --}}
                <div class="grid grid-cols-2 gap-4 my-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="space-y-1 text-xs">
                        <h3 class="text-[11px] font-black text-purple-950 uppercase tracking-wider border-b border-slate-200 pb-0.5 mb-1.5 flex items-center gap-1.5">
                            🎓 {{ __('Informations Élève') }}
                        </h3>
                        <p class="font-bold text-slate-700">
                            Matricule: <span class="text-purple-900 font-black">{{ $reportCard->student->matricule }}</span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Nom &amp; Prénom: <span class="text-slate-900 font-black uppercase">{{ $reportCard->student->last_name }} {{ $reportCard->student->first_name }}</span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Classe: <span class="text-purple-900 font-extrabold">{{ $reportCard->schoolClass->level->cycle->name }} &bull; {{ $reportCard->schoolClass->name }}</span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Effectif &amp; Genre: <span class="px-2 py-0.5 bg-purple-100 text-purple-900 rounded font-black text-[10px]">{{ $reportCard->total_students }} élèves</span> &bull; <span class="text-slate-800 font-bold">{{ $reportCard->student->gender === 'M' ? 'Masculin' : 'Féminin' }}</span>
                        </p>
                    </div>

                    <div class="space-y-1 text-xs">
                        <h3 class="text-[11px] font-black text-purple-950 uppercase tracking-wider border-b border-slate-200 pb-0.5 mb-1.5 flex items-center gap-1.5">
                            🏆 {{ __('Résultats & Bilan Général') }}
                        </h3>
                        <p class="font-bold text-slate-700">
                            Moyenne Générale: <span class="text-base font-black {{ $genAvg >= $passingMark ? 'text-emerald-700' : 'text-red-600' }}">{{ number_format($genAvg, 2) }} / {{ $scaleMax }}</span>
                            <span class="ml-1.5 px-2 py-0.5 rounded text-[10px] font-black {{ $genAvg >= $passingMark ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                {{ $genAvg >= $passingMark ? 'Admis(e)' : 'Insuffisant' }}
                            </span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Rang dans la classe: <span class="text-amber-700 font-black text-sm">{{ $rankFormatted }}</span> <span class="text-slate-500 font-normal">sur {{ $reportCard->total_students }} élèves</span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Moyenne de Classe: <span class="text-slate-800 font-medium">Min: <strong class="text-red-600">{{ $faibleMoy }}</strong> &bull; Moy: <strong class="text-purple-950">{{ $moyClasse }}</strong> &bull; Max: <strong class="text-emerald-700">{{ $forteMoy }}</strong></span>
                        </p>
                        <p class="font-bold text-slate-700">
                            Assiduité &amp; Conduite: <span class="text-purple-900 font-bold">{{ $absNonJust }} abs. non just.</span> &bull; <span class="text-slate-700">{{ $retards }} retard(s)</span> &bull; <span class="px-2 py-0.5 bg-purple-100 text-purple-900 rounded font-black text-[10px]">{{ $conduiteChoice }}</span>
                        </p>
                    </div>
                </div>

                {{-- 3. Grades Table Section (Style Reçu) --}}
                <div class="my-4">
                    <h3 class="text-[11px] font-black text-purple-950 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        📊 {{ __('Détail des Matières & Évaluations Effectuées') }}
                    </h3>

                    @if ($isMaternelle)
                        {{-- Modèle Maternelle / Préscolaire --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-purple-950 text-white text-[10px] font-black uppercase tracking-wider">
                                        <th class="p-2.5" style="width: 45%;">Domaines d'Activités & Éveil</th>
                                        <th class="p-2.5 text-center" style="width: 15%;">Note /10</th>
                                        <th class="p-2.5 text-center" style="width: 20%;">Niveau d'Acquisition</th>
                                        <th class="p-2.5" style="width: 20%;">Observations</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 text-xs font-bold text-slate-800">
                                    @forelse ($subjectDetails as $detail)
                                        @php
                                            $ms = $detail['ms'] !== null ? (float) $detail['ms'] : null;
                                        @endphp
                                        <tr class="hover:bg-purple-50/30 transition">
                                            <td class="p-2.5">
                                                <span class="font-extrabold text-purple-950">{{ $detail['subject'] }}</span>
                                            </td>
                                            <td class="p-2.5 text-center font-black {{ $ms !== null && $ms >= 5 ? 'text-emerald-700' : 'text-red-600' }}">
                                                {{ $ms !== null ? number_format($ms, 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center text-[11px]">
                                                @if($ms !== null)
                                                    <span class="px-2 py-0.5 rounded font-black text-[9px] {{ $ms >= 8 ? 'bg-emerald-100 text-emerald-800' : ($ms >= 6 ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                                                        {{ $ms >= 8 ? 'Très Bien Acquis' : ($ms >= 6 ? 'Bien Acquis' : ($ms >= 5 ? 'En voie' : 'À encourager')) }}
                                                    </span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="p-2.5 text-slate-600 text-[11px] font-normal">
                                                {{ $detail['appreciation'] ?? 'Participe activement' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="p-3 text-center text-slate-500 italic text-xs">
                                                Aucune évaluation enregistrée pour cette période.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-purple-50 font-black text-xs text-purple-950 border-t-2 border-purple-200">
                                    <tr>
                                        <td class="p-2.5">BILAN GLOBAL D'ÉVEIL</td>
                                        <td class="p-2.5 text-center text-emerald-700 font-black text-sm">{{ number_format($genAvg, 2) }} / 10</td>
                                        <td class="p-2.5 text-center">Rang: {{ $rankFormatted }}</td>
                                        <td class="p-2.5 text-purple-900">{{ $reportCard->appreciationLabel }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                    @elseif ($isPrimaire)
                        {{-- Modèle Primaire --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-purple-950 text-white text-[10px] font-black uppercase tracking-wider">
                                        <th class="p-2.5" style="width: 35%;">Matières Enseignées</th>
                                        <th class="p-2.5 text-center" style="width: 15%;">Composition /10</th>
                                        <th class="p-2.5 text-center" style="width: 10%;">COEF</th>
                                        <th class="p-2.5 text-center" style="width: 15%;">Total Points</th>
                                        <th class="p-2.5 text-center" style="width: 10%;">Rang</th>
                                        <th class="p-2.5" style="width: 15%;">Appréciation</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 text-xs font-bold text-slate-800">
                                    @forelse ($subjectDetails as $detail)
                                        @php
                                            $compo = $detail['nc'] !== null ? (float)$detail['nc'] : ($detail['ms'] !== null ? (float)$detail['ms'] : null);
                                        @endphp
                                        <tr class="hover:bg-purple-50/30 transition">
                                            <td class="p-2.5">
                                                <span class="font-extrabold text-purple-950">{{ $detail['subject'] }}</span>
                                            </td>
                                            <td class="p-2.5 text-center font-black {{ $compo !== null && $compo >= 5 ? 'text-emerald-700' : 'text-red-600' }}">
                                                {{ $compo !== null ? number_format($compo, 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center text-slate-700">{{ $detail['coefficient'] }}</td>
                                            <td class="p-2.5 text-center font-black text-slate-900">
                                                {{ $detail['weighted'] !== null ? number_format((float)$detail['weighted'], 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center font-black text-amber-700">
                                                {{ $detail['rank'] ? $detail['rank'] . ($detail['rank'] == 1 ? 'er' : 'e') : '—' }}
                                            </td>
                                            <td class="p-2.5 text-slate-600 text-[11px] font-normal truncate">
                                                {{ $detail['appreciation'] }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="p-3 text-center text-slate-500 italic text-xs">
                                                Aucune note enregistrée pour cette période.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-purple-50 font-black text-xs text-purple-950 border-t-2 border-purple-200">
                                    <tr>
                                        <td class="p-2.5 uppercase">TOTAL &bull; MOYENNE GÉNÉRALE</td>
                                        <td class="p-2.5 text-center text-emerald-700 font-black text-sm">{{ number_format($genAvg, 2) }} / 10</td>
                                        <td class="p-2.5 text-center">{{ $totalCoeff }}</td>
                                        <td class="p-2.5 text-center">{{ $totalPoints }}</td>
                                        <td class="p-2.5 text-center text-amber-700 font-black">{{ $rankFormatted }}</td>
                                        <td class="p-2.5 text-purple-900 font-bold text-[11px]">{{ $reportCard->appreciationLabel }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                    @else
                        {{-- Modèle Secondaire (Collège & Lycée) --}}
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-purple-950 text-white text-[10px] font-black uppercase tracking-wider">
                                        <th class="p-2.5" style="width: 28%;">Matières Enseignées</th>
                                        <th class="p-2.5 text-center" style="width: 8%;">MC /20</th>
                                        <th class="p-2.5 text-center" style="width: 8%;">NC /20</th>
                                        <th class="p-2.5 text-center bg-purple-900" style="width: 9%;">MS /20</th>
                                        <th class="p-2.5 text-center" style="width: 7%;">COEF</th>
                                        <th class="p-2.5 text-center" style="width: 10%;">Total Points</th>
                                        <th class="p-2.5 text-center" style="width: 7%;">Rang</th>
                                        <th class="p-2.5 text-center" style="width: 12%;">Appréciation</th>
                                        <th class="p-2.5 text-center" style="width: 11%;">Professeur</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 text-xs font-bold text-slate-800">
                                    @forelse ($subjectDetails as $detail)
                                        @php
                                            $ms = $detail['ms'] !== null ? (float) $detail['ms'] : null;
                                        @endphp
                                        <tr class="hover:bg-purple-50/30 transition">
                                            <td class="p-2.5">
                                                <span class="font-extrabold text-purple-950">{{ $detail['subject'] }}</span>
                                            </td>
                                            <td class="p-2.5 text-center text-slate-600 font-normal">
                                                {{ $detail['mc'] !== null ? number_format((float)$detail['mc'], 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center text-slate-600 font-normal">
                                                {{ $detail['nc'] !== null ? number_format((float)$detail['nc'], 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center font-black {{ $ms !== null && $ms >= 10 ? 'text-emerald-700 bg-emerald-50/50' : 'text-red-600 bg-red-50/50' }}">
                                                {{ $ms !== null ? number_format($ms, 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center text-slate-700">{{ $detail['coefficient'] }}</td>
                                            <td class="p-2.5 text-center font-black text-slate-900">
                                                {{ $detail['weighted'] !== null ? number_format((float)$detail['weighted'], 2) : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center font-black text-amber-700">
                                                {{ $detail['rank'] ? $detail['rank'] . ($detail['rank'] == 1 ? 'er' : 'e') : '—' }}
                                            </td>
                                            <td class="p-2.5 text-center text-slate-600 text-[11px] font-normal truncate">
                                                {{ $detail['appreciation'] }}
                                            </td>
                                            <td class="p-2.5 text-center text-slate-400 text-[10px] font-normal truncate">
                                                {{ $detail['teacher'] ?? '—' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="p-3 text-center text-slate-500 italic text-xs">
                                                Aucune note enregistrée pour cette période.
                                            </td>
                                        </tr>
                                    @endforelse

                                    {{-- Sous-totaux Matières Littéraires & Scientifiques --}}
                                    <tr class="bg-slate-50/80 font-bold text-slate-900 border-t border-slate-200">
                                        <td colspan="2" rowspan="2" class="p-2.5 align-middle text-center uppercase font-black text-xs border-r border-slate-200 text-purple-950">
                                            SOUS-TOTAUX
                                        </td>
                                        <td class="p-2 text-left font-black text-[11px] border-r border-slate-200 text-purple-900">Moy. Littér. :</td>
                                        <td class="p-2 text-center font-black text-xs text-purple-950 border-r border-slate-200">{{ $moyLit }}</td>
                                        <td colspan="5" class="p-2 text-slate-400 text-[10px] italic">Coefficients &amp; moyennes groupés</td>
                                    </tr>
                                    <tr class="bg-slate-50/80 font-bold text-slate-900 border-t border-slate-200">
                                        <td class="p-2 text-left font-black text-[11px] border-r border-slate-200 text-purple-900">Moy. Scient. :</td>
                                        <td class="p-2 text-center font-black text-xs text-purple-950 border-r border-slate-200">{{ $moySci }}</td>
                                        <td colspan="5" class="p-2 text-slate-400 text-[10px] italic">Coefficients &amp; moyennes groupés</td>
                                    </tr>
                                </tbody>
                                <tfoot class="bg-purple-50 font-black text-xs text-purple-950 border-t-2 border-purple-200">
                                    <tr>
                                        <td colspan="3" class="p-2.5 uppercase tracking-wider text-center">BILAN GÉNÉRAL OFFICIEL</td>
                                        <td class="p-2.5 text-center text-emerald-700 font-black text-sm">{{ number_format($genAvg, 2) }}</td>
                                        <td class="p-2.5 text-center">{{ $totalCoeff }}</td>
                                        <td class="p-2.5 text-center">{{ $totalPoints }}</td>
                                        <td class="p-2.5 text-center text-amber-700 font-black">{{ $rankFormatted }}</td>
                                        <td colspan="2" class="p-2.5 text-center text-purple-900 font-bold text-[11px]">{{ $reportCard->appreciationLabel }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- 4. Bottom Progression & Discipline Grid --}}
                <div class="grid grid-cols-2 gap-4 my-4 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    {{-- Progression Annuelle --}}
                    <div>
                        <h4 class="text-[11px] font-black text-purple-950 uppercase tracking-wider border-b border-slate-200 pb-0.5 mb-2 flex items-center gap-1.5">
                            📅 {{ __('Progression Annuelle') }}
                        </h4>
                        @if ($isSemester)
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="p-2 rounded-lg bg-white border border-slate-200">
                                    <div class="text-[9px] font-bold uppercase text-slate-500">1er Semestre</div>
                                    <div class="text-xs font-black text-slate-900 mt-0.5">{{ $sem1 }}</div>
                                </div>
                                <div class="p-2 rounded-lg bg-white border border-slate-200">
                                    <div class="text-[9px] font-bold uppercase text-slate-500">2ème Semestre</div>
                                    <div class="text-xs font-black text-slate-900 mt-0.5">{{ $sem2 }}</div>
                                </div>
                                <div class="p-2 rounded-lg bg-amber-50 border border-amber-200">
                                    <div class="text-[9px] font-bold uppercase text-amber-800">Moy. Annuelle</div>
                                    <div class="text-xs font-black text-amber-900 mt-0.5">{{ $annuelle }}</div>
                                </div>
                            </div>
                        @else
                            <div class="grid grid-cols-4 gap-1.5 text-center">
                                <div class="p-2 rounded-lg bg-white border border-slate-200">
                                    <div class="text-[9px] font-bold uppercase text-slate-500">Trimestre 1</div>
                                    <div class="text-xs font-black text-slate-900 mt-0.5">{{ $t1 }}</div>
                                </div>
                                <div class="p-2 rounded-lg bg-white border border-slate-200">
                                    <div class="text-[9px] font-bold uppercase text-slate-500">Trimestre 2</div>
                                    <div class="text-xs font-black text-slate-900 mt-0.5">{{ $t2 }}</div>
                                </div>
                                <div class="p-2 rounded-lg bg-white border border-slate-200">
                                    <div class="text-[9px] font-bold uppercase text-slate-500">Trimestre 3</div>
                                    <div class="text-xs font-black text-slate-900 mt-0.5">{{ $t3 }}</div>
                                </div>
                                <div class="p-2 rounded-lg bg-amber-50 border border-amber-200">
                                    <div class="text-[9px] font-bold uppercase text-amber-800">Moy. Annuelle</div>
                                    <div class="text-xs font-black text-amber-900 mt-0.5">{{ $annuelle }}</div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Distinctions & Décision du Conseil --}}
                    <div>
                        <h4 class="text-[11px] font-black text-purple-950 uppercase tracking-wider border-b border-slate-200 pb-0.5 mb-2 flex items-center gap-1.5">
                            🎖️ {{ __('Distinctions & Décision du Conseil') }}
                        </h4>
                        <div class="space-y-1 text-xs">
                            <p class="font-bold text-slate-700">
                                Tableau d'Honneur : <span class="text-purple-900 font-black">{{ $honneurChoice }}</span>
                            </p>
                            <p class="font-bold text-slate-700">
                                Mention Travail : <span class="text-slate-900 font-bold">{{ $travailChoice }}</span>
                            </p>
                            <p class="font-bold text-slate-700">
                                Décision : <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded font-black text-[10px]">{{ $reportCard->isPassing ? 'Admis(e)' : 'Doit progresser' }}</span>
                            </p>
                            <p class="font-bold text-slate-700">
                                Appréciation Générale : <span class="text-purple-950 font-black italic">« {{ $reportCard->appreciation ?? $reportCard->appreciationLabel }} »</span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- 5. Signatures & Stamp Block (Strictement calqué sur le style du reçu) --}}
                <div class="grid grid-cols-2 gap-6 mt-6 pt-4 border-t border-slate-200 text-xs">
                    <div class="text-center">
                        <p class="font-extrabold text-slate-700 uppercase tracking-wider mb-8">
                            Signature du Parent / Tuteur Légal
                        </p>
                        <p class="text-[9px] text-slate-400 italic">Lu et approuvé</p>
                    </div>

                    <div class="text-center">
                        <p class="font-extrabold text-purple-950 uppercase tracking-wider mb-1">
                            {{ $cycle?->signatureTitle() ?? 'Le Chef d\'Établissement' }}
                        </p>
                        <p class="text-[10px] font-bold text-slate-600 mb-4">
                            Administrateur Principal
                        </p>
                        <div class="w-28 h-12 border-2 border-dashed border-purple-300 rounded-lg mx-auto flex items-center justify-center text-[9px] text-purple-400 font-bold uppercase tracking-widest">
                            [ Cachet Officiel ]
                        </div>
                    </div>
                </div>

                {{-- 6. Notice Footer --}}
                <div class="mt-4 text-center text-[9px] text-slate-400 border-t border-slate-100 pt-2">
                    Ce bulletin officiel est délivré par le Complexe Scolaire Privé Les Rois du Sahel. Conservez ce document précieusement.
                </div>

            </div>

            {{-- Formulaire d'édition de l'appréciation du conseil / directeur (masqué à l'impression) --}}
            @if (! ($reportCard->period?->is_closed || $reportCard->period?->academicYear?->is_closed))
                <div class="no-print mt-6 bg-white rounded-3xl p-6 shadow-lg border border-slate-200/80">
                    <form method="POST" action="{{ route('report-cards.appreciation.update', $reportCard) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center justify-between gap-2">
                            <label for="rc-appreciation" class="text-xs font-black uppercase tracking-wider text-purple-950 flex items-center gap-2">
                                <span>✏️</span>
                                <span>Personnaliser l'Appréciation du Conseil / Direction</span>
                            </label>
                            <span class="text-[10px] font-bold text-slate-400">Visible sur le bulletin en ligne et le PDF</span>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input id="rc-appreciation" type="text" name="appreciation" required maxlength="500"
                                   value="{{ old('appreciation', $reportCard->appreciation) }}"
                                   class="flex-1 text-sm font-bold rounded-xl border-purple-300 focus:border-purple-600 focus:ring-purple-600 shadow-xs" />
                            <button type="submit"
                                    class="px-5 py-2.5 bg-purple-900 hover:bg-purple-800 text-amber-300 font-black text-xs uppercase tracking-wider rounded-xl shadow-md transition shrink-0">
                                💾 Enregistrer l'appréciation
                            </button>
                        </div>
                        @error('appreciation')
                            <p class="text-xs text-red-600 font-bold">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            @endif

        </div>
    </div>

    {{-- Strict 1-Page A4 Print & PDF CSS (Identique au Reçu d'inscription) --}}
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        @media print {
            html, body {
                height: 100% !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
                color: black !important;
            }
            .no-print, nav, aside, header, footer {
                display: none !important;
            }
            .printable-area {
                padding: 0 !important;
                margin: 0 !important;
                background: white !important;
            }
            .receipt-card {
                box-shadow: none !important;
                border: 1px solid #94a3b8 !important;
                border-radius: 8px !important;
                padding: 16px !important;
                max-height: 275mm !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</x-app-layout>
