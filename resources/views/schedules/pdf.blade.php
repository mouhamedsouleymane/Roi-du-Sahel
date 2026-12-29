<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Emploi du Temps — {{ $schoolClass->name }}</title>
    <style>
        @page {
            margin: 5mm 7mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #1e1b4b;
            background: #ffffff;
            padding: 0;
        }

        .header {
            background-color: #3b0764;
            color: #ffffff;
            padding: 6px 10px;
            margin-bottom: 5px;
            border-radius: 3px;
        }

        .school-name {
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .school-subtitle {
            font-size: 7px;
            opacity: 0.8;
            margin-top: 1px;
        }

        .header-meta {
            font-size: 7px;
            opacity: 0.8;
            margin-top: 1px;
        }

        .class-title {
            font-size: 11px;
            font-weight: bold;
            margin-top: 3px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 3px;
        }

        .class-meta {
            font-size: 6.5px;
            opacity: 0.75;
            margin-bottom: 1px;
        }

        .stat-pill {
            display: inline-block;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.5px 6px;
            border-radius: 20px;
            font-size: 6.5px;
            font-weight: bold;
            margin-top: 1px;
        }

        /* Grille */
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead tr {
            background-color: #3b0764;
            color: #ffffff;
        }

        thead th {
            padding: 4px 2px;
            text-align: center;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            border-right: 1px solid rgba(255, 255, 255, 0.15);
        }

        thead th:last-child {
            border-right: none;
        }

        thead th.time-col {
            width: 68px;
            background-color: #2e1065;
        }

        tbody tr {
            border-bottom: 1px solid #e2e8f0;
            page-break-inside: avoid;
        }

        tbody tr:nth-child(even) {
            background-color: #f8f7ff;
        }

        tbody tr.pause-row {
            background-color: #fefce8;
        }

        tbody td {
            padding: 2px 3px;
            vertical-align: middle;
            border-right: 1px solid #e2e8f0;
        }

        tbody td:last-child {
            border-right: none;
        }

        .time-cell {
            text-align: center;
            background-color: #f1f0ff;
            font-size: 7.5px;
            font-weight: bold;
            color: #3b0764;
        }

        .time-label {
            display: block;
            background: #ddd6fe;
            color: #3b0764;
            padding: 1px 2px;
            border-radius: 2px;
            font-size: 6.5px;
        }

        .pause-label {
            display: block;
            color: #b45309;
            font-size: 6.5px;
            margin-top: 0;
        }

        .slot-card {
            background: #ede9fe;
            border: 1px solid #c4b5fd;
            border-left: 3px solid #7c3aed;
            border-radius: 2px;
            padding: 3px 5px;
            margin-bottom: 0;
        }

        .slot-subject {
            font-size: 8px;
            font-weight: bold;
            color: #3b0764;
            line-height: 1.25;
        }

        .slot-teacher {
            font-size: 7.5px;
            color: #5b21b6;
            margin-top: 1px;
        }

        .slot-time {
            font-size: 7px;
            color: #7c3aed;
            font-weight: bold;
            margin-top: 1px;
        }

        .slot-room {
            font-size: 6.5px;
            color: #6b7280;
            margin-top: 1px;
        }

        .empty-cell {
            color: #d1d5db;
            text-align: center;
            font-size: 8px;
            padding-top: 4px;
        }

        /* Légende */
        .legend {
            margin-top: 6px;
            padding: 5px 8px;
            background: #f8f7ff;
            border: 1px solid #e0d9ff;
            border-radius: 3px;
            page-break-inside: avoid;
        }

        .legend-title {
            font-size: 7.5px;
            font-weight: bold;
            color: #3b0764;
            margin-bottom: 3px;
            text-transform: uppercase;
        }

        .legend-item {
            display: inline-block;
            font-size: 7px;
            color: #5b21b6;
            margin-right: 12px;
            margin-bottom: 1px;
        }

        /* Pied de page */
        .footer {
            margin-top: 2px;
            border-top: 1px solid #e2e8f0;
            padding-top: 2px;
            font-size: 6px;
            color: #9ca3af;
            page-break-inside: avoid;
        }

        .signature-box {
            border: 1px solid #d1d5db;
            padding: 1px 6px;
            border-radius: 2px;
            font-size: 6px;
            color: #6b7280;
            text-align: center;
            width: 90px;
            margin-top: 1px;
            margin-left: auto;
        }

        .duplicate-divider {
            border-top: 1px dashed #94a3b8;
            margin: 4mm 0;
            text-align: center;
            position: relative;
        }

        .duplicate-divider span {
            background: #ffffff;
            padding: 0 8px;
            font-size: 7px;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .copy-block {
            min-height: 135mm;
            page-break-inside: avoid;
        }

        .compact-copy .slot-card {
            padding: 1px 3px;
        }

        .compact-copy .slot-subject {
            font-size: 6.8px;
            line-height: 1.1;
        }

        .compact-copy tbody td {
            padding: 1px 2px;
        }
    </style>
</head>

<body>

    @for ($copy = 1; $copy <= 2; $copy++)
        @if ($copy === 2)
            <div class="duplicate-divider"><span>✂ Duplicata</span></div>
        @endif
        <div class="copy-block {{ $schoolClass->isPrimaire() ? 'compact-copy' : '' }}">

    {{-- EN-TÊTE --}}
    <div class="header">
        <div class="school-name">{{ $schoolName }}</div>
        @if ($schoolAddress)
            <div class="school-subtitle">{{ $schoolAddress }}</div>
        @endif
        @if ($activeYear)
            <div class="header-meta">Année Scolaire : {{ $activeYear->name }}</div>
        @endif
        <div class="class-meta">{{ $schoolClass->level->cycle->name ?? '' }} &bull; {{ $schoolClass->level->name ?? '' }}
        </div>
        <div class="class-title">Emploi du Temps — {{ $schoolClass->name }}</div>
        <div class="stat-pill">{{ $schedules->flatten()->count() }} créneau(x) programmé(s)</div>
    </div>

    {{-- GRILLE --}}
    @php
        $isPrimaire = $schoolClass->isPrimaire();
        $isSecondary = $schoolClass->isSecondary();
        $allSlots = $schedules->flatten();
        $daysList = [
            'LUNDI' => 'Lundi',
            'MARDI' => 'Mardi',
            'MERCREDI' => 'Mercredi',
            'JEUDI' => 'Jeudi',
            'VENDREDI' => 'Vendredi',
        ];
        if (! $isPrimaire && $allSlots->contains('day_of_week', 'SAMEDI')) {
            $daysList['SAMEDI'] = 'Samedi';
        }

        $timeSlots = \App\Models\Schedule::extractTimeSlots($allSlots, $isPrimaire, $isSecondary);
        $slotCount = max(1, $timeSlots->count());
        $rowHeightMm = number_format(min(13.0, 76 / $slotCount), 1, '.', '');
    @endphp

    <table>
        <thead>
            <tr>
                <th class="time-col">Horaires</th>
                @foreach ($daysList as $dayKey => $dayLabel)
                    <th>{{ $dayLabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($timeSlots as $slot)
                @if ($slot['is_pause'] ?? false)
                    <tr class="pause-row" style="background-color: #fffbeb; border-top: 1.5px solid #cbd5e1; border-bottom: 1.5px solid #cbd5e1;">
                        <td class="time-cell" style="background-color: #f8fafc; height: {{ $rowHeightMm }}mm; vertical-align: middle;">
                            <span class="time-label" style="background: #fef3c7; color: #92400e;">{{ $slot['label'] }}</span>
                        </td>
                        <td colspan="{{ count($daysList) }}" style="height: {{ $rowHeightMm }}mm; text-align: center; vertical-align: middle; padding: 3px; background-color: #fffbeb;">
                            <div style="font-weight: bold; font-size: 9px; color: #0f172a; line-height: 1.2;">{{ $slot['pause_title'] ?? $slot['label'] }}</div>
                            <div style="font-weight: bold; font-size: 8px; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 1px;">{{ $slot['pause_subtitle'] ?? 'RECREATION' }}</div>
                        </td>
                    </tr>
                @else
                    <tr>
                        <td class="time-cell" style="height: {{ $rowHeightMm }}mm; vertical-align: middle;">
                            <span class="time-label">{{ $slot['label'] }}</span>
                        </td>
                        @foreach ($daysList as $dayKey => $dayLabel)
                            @php
                                $cellSlots = $allSlots->filter(function ($s) use ($dayKey, $slot) {
                                    $sStart = is_string($s->start_time) ? substr($s->start_time, 0, 5) : $s->start_time?->format('H:i');
                                    $sEnd = is_string($s->end_time) ? substr($s->end_time, 0, 5) : $s->end_time?->format('H:i');
                                    return $s->day_of_week === $dayKey &&
                                        $sStart === $slot['start'] &&
                                        $sEnd === $slot['end'];
                                });
                            @endphp
                            <td>
                                @forelse ($cellSlots as $s)
                                    <div class="slot-card">
                                        <div class="slot-subject">{{ $s->subject?->name }}</div>
                                    </div>
                                @empty
                                    <div class="empty-cell">—</div>
                                @endforelse
                            </td>
                        @endforeach
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    {{-- PIED DE PAGE --}}
    <div class="footer">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="border: none; padding: 0; vertical-align: bottom; line-height: 1.5;">
                    <div>Document généré le {{ now()->locale('fr')->isoFormat('D MMMM YYYY') }} à
                        {{ now()->format('H\hi') }}</div>
                    <div>{{ $activeYear?->name ?? '' }} — {{ $schoolName }}</div>
                </td>
                <td style="border: none; padding: 0; text-align: right; vertical-align: bottom;">
                    <div>Le Directeur</div>
                    <div class="signature-box">
                        <div style="height: 10px;"></div>
                        <div>Signature &amp; Cachet</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
        </div>
    @endfor

</body>

</html>
