<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Bulletin — {{ $reportCard->student?->matricule }} — {{ $reportCard->student?->last_name }} {{ $reportCard->student?->first_name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 6mm 8mm 6mm 8mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 7.2pt;
            color: #1e293b;
            background: #ffffff;
            line-height: 9pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        td, th {
            vertical-align: middle;
        }

        .receipt-card {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #ffffff;
            position: relative;
        }

        /* En-tête officiel façon reçu */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #581c87;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
            border: none;
        }

        .school-title {
            font-size: 11pt;
            font-weight: bold;
            color: #3b0764;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            line-height: 12pt;
        }

        .school-sub {
            font-size: 7pt;
            font-weight: bold;
            color: #d97706;
            text-transform: uppercase;
            letter-spacing: 1pt;
            line-height: 9pt;
        }

        .school-motto {
            font-size: 6pt;
            font-weight: bold;
            color: #64748b;
            line-height: 8pt;
        }

        .school-contact {
            font-size: 5.8pt;
            color: #94a3b8;
            line-height: 7.5pt;
        }

        .bulletin-badge {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 6px 10px;
            text-align: right;
        }

        .badge-title {
            font-size: 6.5pt;
            font-weight: bold;
            color: #78350f;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            display: block;
            margin-bottom: 2pt;
        }

        .badge-ref {
            font-size: 8.5pt;
            font-weight: bold;
            color: #3b0764;
            font-family: monospace;
            line-height: 10pt;
        }

        .badge-meta {
            font-size: 6.8pt;
            color: #475569;
            line-height: 8.5pt;
        }

        .badge-period {
            font-size: 7pt;
            font-weight: bold;
            color: #581c87;
            line-height: 9pt;
        }

        /* Cartouches Infos Élève & Résultats */
        .info-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 8px;
        }

        .info-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 6.8pt;
            line-height: 9.5pt;
        }

        .card-header {
            font-size: 7.2pt;
            font-weight: bold;
            color: #3b0764;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }

        .info-label {
            color: #475569;
            font-weight: bold;
        }

        .info-val {
            color: #0f172a;
            font-weight: bold;
        }

        .info-val-purple {
            color: #581c87;
            font-weight: bold;
        }

        .badge-pill-green {
            background-color: #d1fae5;
            color: #065f46;
            font-weight: bold;
            font-size: 6pt;
            padding: 1px 4px;
            border-radius: 4px;
            display: inline-block;
        }

        .badge-pill-red {
            background-color: #fee2e2;
            color: #991b1b;
            font-weight: bold;
            font-size: 6pt;
            padding: 1px 4px;
            border-radius: 4px;
            display: inline-block;
        }

        .badge-pill-purple {
            background-color: #f3e8ff;
            color: #581c87;
            font-weight: bold;
            font-size: 6pt;
            padding: 1px 4px;
            border-radius: 4px;
            display: inline-block;
        }

        /* Section titres */
        .section-title {
            font-size: 7.2pt;
            font-weight: bold;
            color: #3b0764;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
            margin-bottom: 4px;
            margin-top: 4px;
        }

        /* Tableau des notes */
        .grades-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #cbd5e1;
            margin-bottom: 6px;
        }

        .grades-table th {
            background-color: #3b0764;
            color: #ffffff;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 4px 3px;
            border: 1px solid #4c1d95;
            text-align: center;
        }

        .grades-table td {
            border: 1px solid #e2e8f0;
            padding: 3px 3px;
            font-size: 6.8pt;
            line-height: 8.5pt;
        }

        .grades-table tr:nth-child(even) {
            background-color: #faf5ff/20;
        }

        .grades-table .highlight-col {
            background-color: #f5f3ff;
            font-weight: bold;
        }

        .grades-table tfoot td {
            background-color: #faf5ff;
            color: #3b0764;
            font-weight: bold;
            border-top: 2px solid #c084fc;
            padding: 4px 3px;
            font-size: 7pt;
        }

        /* Grille bas de page (Progression & Distinctions) */
        .bottom-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 6px;
        }

        .sub-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 3px;
            background: #ffffff;
            text-align: center;
        }

        .sub-box-title {
            font-size: 5.5pt;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }

        .sub-box-val {
            font-size: 7.5pt;
            font-weight: bold;
            color: #0f172a;
        }

        /* Signatures */
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }

        .signatures-table td {
            vertical-align: top;
            text-align: center;
            border: none;
            width: 50%;
        }

        .sign-title {
            font-size: 7pt;
            font-weight: bold;
            color: #334155;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .sign-title-purple {
            font-size: 7pt;
            font-weight: bold;
            color: #3b0764;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .sign-sub {
            font-size: 6pt;
            color: #64748b;
            margin-bottom: 4px;
        }

        .stamp-box {
            width: 90pt;
            height: 38pt;
            border: 1.5px dashed #c084fc;
            border-radius: 6px;
            margin: 0 auto;
            text-align: center;
            line-height: 38pt;
            font-size: 6.5pt;
            font-weight: bold;
            color: #a855f7;
            text-transform: uppercase;
            letter-spacing: 0.5pt;
        }

        .stamp-img {
            max-height: 44pt;
            max-width: 95pt;
        }

        .footer-notice {
            margin-top: 6px;
            border-top: 1px solid #f1f5f9;
            padding-top: 3px;
            text-align: center;
            font-size: 5.5pt;
            color: #94a3b8;
        }
    </style>
</head>
<body>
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

        $absNonJust = $attendance['unjustified_absences'] ?? 0;
        $retards = $attendance['late_arrivals'] ?? 0;

        $isOutOfTen = $isMaternelle || $isPrimaire;
        $scaleMax = $isOutOfTen ? 10 : 20;
        $passingMark = $isOutOfTen ? 5.0 : 10.0;

        $logoBase64 = null;
        if (file_exists(public_path('images/logo_roi.jpeg'))) {
            $logoBase64 = 'data:image/jpeg;base64,' . base64_encode(file_get_contents(public_path('images/logo_roi.jpeg')));
        } elseif (file_exists(public_path('images/logo_roi_clean.png'))) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/logo_roi_clean.png')));
        }

        $stampBase64 = null;
        if ($isLycee && file_exists(public_path('images/stamp_lycee.png'))) {
            $stampBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/stamp_lycee.png')));
        } elseif ($isCollege && file_exists(public_path('images/stamp_college.png'))) {
            $stampBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/stamp_college.png')));
        } elseif ($isPrimaire && file_exists(public_path('images/stamp_primaire.png'))) {
            $stampBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/stamp_primaire.png')));
        } elseif ($isMaternelle && file_exists(public_path('images/stamp_maternelle.png'))) {
            $stampBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/stamp_maternelle.png')));
        } elseif (file_exists(public_path('images/stamp_from_bulletin.png'))) {
            $stampBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/stamp_from_bulletin.png')));
        }
    @endphp

    <div class="receipt-card">

        {{-- 1. En-tête officiel dans le même style que le reçu d'inscription --}}
        <table class="header-table">
            <tr>
                <td style="width: 55pt; text-align: left; vertical-align: middle;">
                    @if ($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo CSP Les Rois du Sahel" style="width: 48pt; height: 48pt; border-radius: 50%; border: 2px solid #f59e0b;">
                    @endif
                </td>
                <td style="text-align: left; vertical-align: middle; padding-left: 6px;">
                    <div class="school-title">LES ROIS DU SAHEL</div>
                    <div class="school-sub">COMPLEXE SCOLAIRE PRIVÉ</div>
                    <div class="school-motto">DISCIPLINE • TRAVAIL • SUCCÈS</div>
                    <div class="school-contact">Niamey, Niger &bull; Tél: +227 90 00 00 00 / 96 00 00 00</div>
                </td>
                <td style="width: 175pt; vertical-align: middle;">
                    <div class="bulletin-badge">
                        <span class="badge-title">BULLETIN OFFICIEL DE NOTES</span>
                        <div class="badge-ref">BUL-{{ str_pad($reportCard->id, 4, '0', STR_PAD_LEFT) }}-{{ $reportCard->period->academicYear->name }}</div>
                        <div class="badge-meta">Date: {{ now()->format('d/m/Y') }}</div>
                        <div class="badge-period">{{ $reportCard->period->name }} &bull; {{ $reportCard->period->academicYear->name }}</div>
                    </div>
                </td>
            </tr>
        </table>

        {{-- 2. Cartouches Informations Élève & Résultats Généraux --}}
        <table class="info-table">
            <tr>
                <td class="info-card" style="width: 50%;">
                    <div class="card-header">🎓 INFORMATIONS ÉLÈVE</div>
                    <div><span class="info-label">Matricule :</span> <span class="info-val-purple">{{ $reportCard->student->matricule }}</span></div>
                    <div><span class="info-label">Nom &amp; Prénom :</span> <span class="info-val">{{ strtoupper($reportCard->student->last_name) }} {{ $reportCard->student->first_name }}</span></div>
                    <div><span class="info-label">Classe :</span> <span class="info-val-purple">{{ $reportCard->schoolClass->level->cycle->name }} &bull; {{ $reportCard->schoolClass->name }}</span></div>
                    <div>
                        <span class="info-label">Effectif &amp; Genre :</span>
                        <span class="badge-pill-purple">{{ $reportCard->total_students }} élèves</span> &bull;
                        <span class="info-val">{{ $reportCard->student->gender === 'M' ? 'Masculin' : 'Féminin' }}</span>
                    </div>
                </td>
                <td class="info-card" style="width: 50%;">
                    <div class="card-header">🏆 RÉSULTATS &amp; BILAN GÉNÉRAL</div>
                    <div>
                        <span class="info-label">Moyenne Générale :</span>
                        <span style="font-size: 8.5pt; font-weight: bold; color: {{ $genAvg >= $passingMark ? '#047857' : '#dc2626' }};">
                            {{ number_format($genAvg, 2) }} / {{ $scaleMax }}
                        </span>
                        @if ($genAvg >= $passingMark)
                            <span class="badge-pill-green">Admis(e)</span>
                        @else
                            <span class="badge-pill-red">Insuffisant</span>
                        @endif
                    </div>
                    <div>
                        <span class="info-label">Rang :</span>
                        <span style="font-size: 8.5pt; font-weight: bold; color: #b45309;">{{ $rankFormatted }}</span>
                        <span style="color: #64748b;">sur {{ $reportCard->total_students }} élèves</span>
                    </div>
                    <div>
                        <span class="info-label">Moyenne de Classe :</span>
                        <span>Min: <strong style="color: #dc2626;">{{ $faibleMoy }}</strong> &bull; Moy: <strong>{{ $moyClasse }}</strong> &bull; Max: <strong style="color: #047857;">{{ $forteMoy }}</strong></span>
                    </div>
                    <div>
                        <span class="info-label">Assiduité &amp; Conduite :</span>
                        <span>{{ $absNonJust }} abs. non just. &bull; {{ $retards }} retard(s) &bull; <span class="badge-pill-purple">{{ $conduiteChoice }}</span></span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- 3. Tableau des Notes & Matières --}}
        <div class="section-title">📊 DÉTAIL DES MATIÈRES &amp; ÉVALUATIONS EFFECTUÉES</div>

        @if ($isMaternelle)
            {{-- Maternelle --}}
            <table class="grades-table">
                <thead>
                    <tr>
                        <th style="width: 45%; text-align: left; padding-left: 6px;">Domaines d'Activités &amp; Éveil</th>
                        <th style="width: 15%;">Note /10</th>
                        <th style="width: 20%;">Niveau d'Acquisition</th>
                        <th style="width: 20%; text-align: left; padding-left: 6px;">Observations</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjectDetails as $detail)
                        @php $ms = $detail['ms'] !== null ? (float) $detail['ms'] : null; @endphp
                        <tr>
                            <td style="font-weight: bold; color: #3b0764; padding-left: 6px;">{{ $detail['subject'] }}</td>
                            <td style="text-align: center; font-weight: bold; color: {{ $ms !== null && $ms >= 5 ? '#047857' : '#dc2626' }};">
                                {{ $ms !== null ? number_format($ms, 2) : '—' }}
                            </td>
                            <td style="text-align: center;">
                                @if($ms !== null)
                                    <span class="{{ $ms >= 6 ? 'badge-pill-green' : 'badge-pill-red' }}">
                                        {{ $ms >= 8 ? 'Très Bien Acquis' : ($ms >= 6 ? 'Bien Acquis' : ($ms >= 5 ? 'En voie' : 'À encourager')) }}
                                    </span>
                                @else — @endif
                            </td>
                            <td style="color: #475569; font-size: 6.2pt; padding-left: 6px;">{{ $detail['appreciation'] ?? 'Participe activement' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align: center; color: #64748b; font-style: italic; padding: 6px;">Aucune évaluation enregistrée.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td style="padding-left: 6px;">BILAN GLOBAL D'ÉVEIL</td>
                        <td style="text-align: center; color: #047857;">{{ number_format($genAvg, 2) }} / 10</td>
                        <td style="text-align: center;">Rang: {{ $rankFormatted }}</td>
                        <td style="padding-left: 6px;">{{ $reportCard->appreciationLabel }}</td>
                    </tr>
                </tfoot>
            </table>

        @elseif ($isPrimaire)
            {{-- Primaire --}}
            <table class="grades-table">
                <thead>
                    <tr>
                        <th style="width: 35%; text-align: left; padding-left: 6px;">Matières Enseignées</th>
                        <th style="width: 15%;">Composition /10</th>
                        <th style="width: 10%;">Coef</th>
                        <th style="width: 15%;">Total Points</th>
                        <th style="width: 10%;">Rang</th>
                        <th style="width: 15%; text-align: left; padding-left: 6px;">Appréciation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjectDetails as $detail)
                        @php $compo = $detail['nc'] !== null ? (float)$detail['nc'] : ($detail['ms'] !== null ? (float)$detail['ms'] : null); @endphp
                        <tr>
                            <td style="font-weight: bold; color: #3b0764; padding-left: 6px;">{{ $detail['subject'] }}</td>
                            <td style="text-align: center; font-weight: bold; color: {{ $compo !== null && $compo >= 5 ? '#047857' : '#dc2626' }};">
                                {{ $compo !== null ? number_format($compo, 2) : '—' }}
                            </td>
                            <td style="text-align: center; color: #334155;">{{ $detail['coefficient'] }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $detail['weighted'] !== null ? number_format((float)$detail['weighted'], 2) : '—' }}</td>
                            <td style="text-align: center; font-weight: bold; color: #b45309;">{{ $detail['rank'] ? $detail['rank'] . ($detail['rank'] == 1 ? 'er' : 'e') : '—' }}</td>
                            <td style="color: #475569; font-size: 6.2pt; padding-left: 6px;">{{ $detail['appreciation'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center; color: #64748b; font-style: italic; padding: 6px;">Aucune note enregistrée.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td style="padding-left: 6px;">TOTAL &bull; MOYENNE GÉNÉRALE</td>
                        <td style="text-align: center; color: #047857;">{{ number_format($genAvg, 2) }} / 10</td>
                        <td style="text-align: center;">{{ $totalCoeff }}</td>
                        <td style="text-align: center;">{{ $totalPoints }}</td>
                        <td style="text-align: center; color: #b45309;">{{ $rankFormatted }}</td>
                        <td style="padding-left: 6px;">{{ $reportCard->appreciationLabel }}</td>
                    </tr>
                </tfoot>
            </table>

        @else
            {{-- Secondaire (Collège & Lycée) --}}
            <table class="grades-table">
                <thead>
                    <tr>
                        <th style="width: 29%; text-align: left; padding-left: 6px;">Matières Enseignées</th>
                        <th style="width: 8%;">MC /20</th>
                        <th style="width: 8%;">NC /20</th>
                        <th style="width: 9%; background-color: #2e1065;">MS /20</th>
                        <th style="width: 7%;">Coef</th>
                        <th style="width: 10%;">Points</th>
                        <th style="width: 7%;">Rang</th>
                        <th style="width: 11%;">Appréciation</th>
                        <th style="width: 11%;">Professeur</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjectDetails as $detail)
                        @php $ms = $detail['ms'] !== null ? (float) $detail['ms'] : null; @endphp
                        <tr>
                            <td style="font-weight: bold; color: #3b0764; padding-left: 6px;">{{ $detail['subject'] }}</td>
                            <td style="text-align: center; color: #475569;">{{ $detail['mc'] !== null ? number_format((float)$detail['mc'], 2) : '—' }}</td>
                            <td style="text-align: center; color: #475569;">{{ $detail['nc'] !== null ? number_format((float)$detail['nc'], 2) : '—' }}</td>
                            <td class="highlight-col" style="text-align: center; color: {{ $ms !== null && $ms >= 10 ? '#047857' : '#dc2626' }};">
                                {{ $ms !== null ? number_format($ms, 2) : '—' }}
                            </td>
                            <td style="text-align: center; color: #334155;">{{ $detail['coefficient'] }}</td>
                            <td style="text-align: center; font-weight: bold;">{{ $detail['weighted'] !== null ? number_format((float)$detail['weighted'], 2) : '—' }}</td>
                            <td style="text-align: center; font-weight: bold; color: #b45309;">{{ $detail['rank'] ? $detail['rank'] . ($detail['rank'] == 1 ? 'er' : 'e') : '—' }}</td>
                            <td style="text-align: center; font-size: 6pt; color: #475569;">{{ $detail['appreciation'] }}</td>
                            <td style="text-align: center; font-size: 5.8pt; color: #64748b;">{{ $detail['teacher'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align: center; color: #64748b; font-style: italic; padding: 6px;">Aucune note enregistrée.</td></tr>
                    @endforelse

                    {{-- Sous-totaux Littéraires et Scientifiques --}}
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td colspan="2" rowspan="2" style="text-align: center; vertical-align: middle; font-size: 6.8pt; color: #3b0764; border-right: 1px solid #cbd5e1;">
                            SOUS-TOTAUX
                        </td>
                        <td style="font-size: 6.5pt; color: #581c87; font-weight: bold; padding-left: 4px;">Moy. Littér. :</td>
                        <td style="text-align: center; font-weight: bold; font-size: 7.2pt; color: #3b0764;">{{ $moyLit }}</td>
                        <td colspan="5" style="color: #94a3b8; font-size: 5.8pt; font-style: italic; padding-left: 6px;">Coefficients &amp; moyennes groupés</td>
                    </tr>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td style="font-size: 6.5pt; color: #581c87; font-weight: bold; padding-left: 4px;">Moy. Scient. :</td>
                        <td style="text-align: center; font-weight: bold; font-size: 7.2pt; color: #3b0764;">{{ $moySci }}</td>
                        <td colspan="5" style="color: #94a3b8; font-size: 5.8pt; font-style: italic; padding-left: 6px;">Coefficients &amp; moyennes groupés</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align: center; padding-left: 6px;">BILAN GÉNÉRAL OFFICIEL</td>
                        <td style="text-align: center; color: #047857; font-size: 8pt;">{{ number_format($genAvg, 2) }}</td>
                        <td style="text-align: center;">{{ $totalCoeff }}</td>
                        <td style="text-align: center;">{{ $totalPoints }}</td>
                        <td style="text-align: center; color: #b45309;">{{ $rankFormatted }}</td>
                        <td colspan="2" style="text-align: center; color: #581c87;">{{ $reportCard->appreciationLabel }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        {{-- 4. Grille Bas : Progression Annuelle & Distinctions --}}
        <table class="bottom-grid">
            <tr>
                <td class="info-card" style="width: 50%;">
                    <div class="card-header">📅 PROGRESSION ANNUELLE</div>
                    @if ($isSemester)
                        <table style="width: 100%; border-collapse: separate; border-spacing: 4px 0;">
                            <tr>
                                <td class="sub-box">
                                    <div class="sub-box-title">1er Semestre</div>
                                    <div class="sub-box-val">{{ $sem1 }}</div>
                                </td>
                                <td class="sub-box">
                                    <div class="sub-box-title">2ème Semestre</div>
                                    <div class="sub-box-val">{{ $sem2 }}</div>
                                </td>
                                <td class="sub-box" style="background-color: #fffbeb; border-color: #fde68a;">
                                    <div class="sub-box-title" style="color: #92400e;">Moy. Annuelle</div>
                                    <div class="sub-box-val" style="color: #78350f;">{{ $annuelle }}</div>
                                </td>
                            </tr>
                        </table>
                    @else
                        <table style="width: 100%; border-collapse: separate; border-spacing: 4px 0;">
                            <tr>
                                <td class="sub-box">
                                    <div class="sub-box-title">Trimestre 1</div>
                                    <div class="sub-box-val">{{ $t1 }}</div>
                                </td>
                                <td class="sub-box">
                                    <div class="sub-box-title">Trimestre 2</div>
                                    <div class="sub-box-val">{{ $t2 }}</div>
                                </td>
                                <td class="sub-box">
                                    <div class="sub-box-title">Trimestre 3</div>
                                    <div class="sub-box-val">{{ $t3 }}</div>
                                </td>
                                <td class="sub-box" style="background-color: #fffbeb; border-color: #fde68a;">
                                    <div class="sub-box-title" style="color: #92400e;">Moy. Annuelle</div>
                                    <div class="sub-box-val" style="color: #78350f;">{{ $annuelle }}</div>
                                </td>
                            </tr>
                        </table>
                    @endif
                </td>

                <td class="info-card" style="width: 50%;">
                    <div class="card-header">🎖️ DISTINCTIONS &amp; DÉCISION DU CONSEIL</div>
                    <div><span class="info-label">Tableau d'Honneur :</span> <span class="info-val-purple">{{ $honneurChoice }}</span></div>
                    <div><span class="info-label">Mention Travail :</span> <span class="info-val">{{ $travailChoice }}</span></div>
                    <div>
                        <span class="info-label">Décision :</span>
                        <span class="{{ $reportCard->isPassing ? 'badge-pill-green' : 'badge-pill-red' }}">
                            {{ $reportCard->isPassing ? 'Admis(e)' : 'Doit progresser' }}
                        </span>
                    </div>
                    <div>
                        <span class="info-label">Appréciation :</span>
                        <span style="font-weight: bold; color: #3b0764; font-style: italic;">« {{ $reportCard->appreciation ?? $reportCard->appreciationLabel }} »</span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- 5. Signatures & Cachet (Style Reçu) --}}
        <table class="signatures-table">
            <tr>
                <td style="width: 50%;">
                    <div class="sign-title">SIGNATURE DU PARENT / TUTEUR LÉGAL</div>
                    <div style="height: 24pt;"></div>
                    <div class="sign-sub" style="font-style: italic;">Lu et approuvé</div>
                </td>
                <td style="width: 50%;">
                    <div class="sign-title-purple">LE CHEF D'ÉTABLISSEMENT / LA DIRECTION</div>
                    <div class="sign-sub">Administrateur Principal</div>
                    @if ($stampBase64)
                        <img src="{{ $stampBase64 }}" class="stamp-img" alt="Cachet Officiel">
                    @else
                        <div class="stamp-box">[ Cachet Officiel ]</div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- 6. Pied de page légal identique au reçu --}}
        <div class="footer-notice">
            Ce bulletin officiel est délivré par le Complexe Scolaire Privé Les Rois du Sahel. Conservez ce document précieusement.
        </div>

    </div>
</body>
</html>
