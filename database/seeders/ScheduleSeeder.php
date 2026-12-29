<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::getActive();
        if (! $activeYear) {
            return;
        }

        // Réinitialiser les créneaux de l'année active pour garantir 0 collision ni doublon
        Schedule::where('academic_year_id', $activeYear->id)->delete();

        $subjectIdsByCode = $this->ensurePrimaireSubjectsExist();

        $assignments = TeacherAssignment::with(['teacher', 'schoolClass.level.cycle', 'subject'])
            ->where('academic_year_id', $activeYear->id)
            ->get()
            ->filter(fn ($a) => $a->teacher && $a->schoolClass && $a->subject)
            ->values();

        if ($assignments->isEmpty()) {
            return;
        }

        // 1. Placer les emplois du temps exacts du cycle Primaire d'après le document officiel
        $primaireClasses = $assignments
            ->filter(fn ($a) => $a->schoolClass->isPrimaire())
            ->groupBy('class_id');

        /** @var array<int, array<string, array<int, array{0: string, 1: string}>>> */
        $teacherBusy = [];

        foreach ($primaireClasses as $classId => $classAssignments) {
            /** @var SchoolClass $cls */
            $cls = $classAssignments->first()->schoolClass;
            $teacherId = (int) $classAssignments->first()->teacher_id;
            $levelLabel = strtoupper((string) ($cls->level?->code ?? $cls->level?->name ?? $cls->name));

            $template = match (true) {
                str_contains($levelLabel, 'CM') => $this->getCmTemplate(),
                str_contains($levelLabel, 'CE') => $this->getCeTemplate(),
                str_contains($levelLabel, 'CP') => $this->getCpTemplate(),
                default => $this->getCiTemplate(),
            };

            foreach ($template as [$day, $start, $end, $subjectCode]) {
                $subjectId = $subjectIdsByCode[$subjectCode] ?? null;
                if (! $subjectId) {
                    continue;
                }

                Schedule::create([
                    'academic_year_id' => $activeYear->id,
                    'class_id' => (int) $classId,
                    'subject_id' => $subjectId,
                    'teacher_id' => $teacherId,
                    'day_of_week' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                    'room_number' => null,
                ]);

                $teacherBusy[$teacherId][$day][] = [$start, $end];
            }
        }

        $coeffsByKey = DB::table('class_subject_coefficients')
            ->get()
            ->keyBy(fn ($row) => $row->level_id.'_'.$row->subject_id);

        $teacherTotalLoad = $assignments->groupBy('teacher_id')->map->count();

        // Ordonner les affectations par charge enseignant décroissante (les plus contraints d'abord)
        $sortedAssignments = $assignments->sortByDesc(function ($a) use ($teacherTotalLoad) {
            return ($teacherTotalLoad[$a->teacher_id] ?? 0) * 1000 + $a->class_id;
        })->values();

        /** @var array<int, array<string, array<int, array{0: string, 1: string}>>> */
        $classBusy = [];

        /** @var array<string, array<int, string>> */
        $usedDaysPerAssignment = [];

        $slotPoolPrimaireCiCpCe = [
            ['08:00:00', '08:15:00'],
            ['08:15:00', '08:45:00'],
            ['08:45:00', '09:30:00'],
            ['09:30:00', '10:00:00'],
            ['10:30:00', '11:00:00'],
            ['11:00:00', '11:30:00'],
            ['11:30:00', '12:00:00'],
            ['12:30:00', '13:00:00'],
            ['13:00:00', '13:30:00'],
            ['13:30:00', '14:00:00'],
        ];

        $slotPoolPrimaireCm = [
            ['08:00:00', '08:30:00'],
            ['08:30:00', '09:30:00'],
            ['09:30:00', '10:00:00'],
            ['10:30:00', '11:15:00'],
            ['11:15:00', '11:30:00'],
            ['11:30:00', '12:00:00'],
            ['12:30:00', '13:30:00'],
            ['13:30:00', '14:00:00'],
        ];

        $slotPoolSecondary2h = [
            ['08:00:00', '10:00:00'],
            ['10:00:00', '12:00:00'],
            ['15:00:00', '17:00:00'],
        ];

        $slotPoolSecondary1h = [
            ['08:00:00', '09:00:00'],
            ['09:00:00', '10:00:00'],
            ['10:00:00', '11:00:00'],
            ['11:30:00', '12:30:00'],
            ['12:30:00', '13:30:00'],
            ['13:30:00', '14:30:00'],
            ['14:30:00', '15:30:00'],
        ];

        $hasOverlap = static function (array $busyMap, int $entityId, string $day, string $start, string $end): bool {
            foreach ($busyMap[$entityId][$day] ?? [] as [$bStart, $bEnd]) {
                if ($start < $bEnd && $end > $bStart) {
                    return true;
                }
            }

            return false;
        };

        $placeSlot = function (
            TeacherAssignment $asn,
            array $candidateDays,
            array $candidateSlots,
            bool $noFridayAfternoon = false,
            bool $wednesdayOnlySeventhHour = false
        ) use (
            $activeYear,
            &$classBusy,
            &$teacherBusy,
            &$usedDaysPerAssignment,
            $hasOverlap
        ): bool {
            $classId = (int) $asn->class_id;
            $teacherId = (int) $asn->teacher_id;
            $key = $classId.'_'.$asn->subject_id;
            $alreadyUsedDays = $usedDaysPerAssignment[$key] ?? [];

            $availableDays = array_values(array_diff($candidateDays, $alreadyUsedDays));
            if (empty($availableDays)) {
                return false;
            }

            usort($availableDays, function ($d1, $d2) use ($classId, $teacherId, $classBusy, $teacherBusy, $candidateDays) {
                $cLoad1 = count($classBusy[$classId][$d1] ?? []);
                $cLoad2 = count($classBusy[$classId][$d2] ?? []);
                if ($cLoad1 !== $cLoad2) {
                    return $cLoad1 <=> $cLoad2;
                }

                $tLoad1 = count($teacherBusy[$teacherId][$d1] ?? []);
                $tLoad2 = count($teacherBusy[$teacherId][$d2] ?? []);
                if ($tLoad1 !== $tLoad2) {
                    return $tLoad1 <=> $tLoad2;
                }

                $idx1 = (array_search($d1, $candidateDays, true) + $classId) % count($candidateDays);
                $idx2 = (array_search($d2, $candidateDays, true) + $classId) % count($candidateDays);

                return $idx1 <=> $idx2;
            });

            foreach ($availableDays as $day) {
                foreach ($candidateSlots as [$start, $end]) {
                    if ($noFridayAfternoon && $day === 'VENDREDI' && $start >= '12:30:00') {
                        continue;
                    }
                    if ($wednesdayOnlySeventhHour && $start === '17:00:00' && $day !== 'MERCREDI') {
                        continue;
                    }
                    if ($hasOverlap($classBusy, $classId, $day, $start, $end)) {
                        continue;
                    }
                    if ($hasOverlap($teacherBusy, $teacherId, $day, $start, $end)) {
                        continue;
                    }

                    Schedule::create([
                        'academic_year_id' => $activeYear->id,
                        'class_id' => $classId,
                        'subject_id' => $asn->subject_id,
                        'teacher_id' => $teacherId,
                        'day_of_week' => $day,
                        'start_time' => $start,
                        'end_time' => $end,
                        'room_number' => null,
                    ]);

                    $classBusy[$classId][$day][] = [$start, $end];
                    $teacherBusy[$teacherId][$day][] = [$start, $end];
                    $usedDaysPerAssignment[$key][] = $day;

                    return true;
                }
            }

            return false;
        };

        // 3 passes : 1re séance obligatoire pour chaque matière, puis 2e/3e séance selon le volume horaire
        foreach ([1, 2, 3] as $pass) {
            foreach ($sortedAssignments as $asn) {
                /** @var SchoolClass $cls */
                $cls = $asn->schoolClass;
                if ($cls->isPrimaire()) {
                    continue;
                }

                $cycleCode = strtoupper((string) ($cls->level?->cycle?->code ?? ''));
                $isMaternelle = $cycleCode === 'MATERNELLE' || str_contains(strtolower((string) $cls->level?->cycle?->name), 'maternelle');

                $coeffRow = $coeffsByKey[$cls->level_id.'_'.$asn->subject_id] ?? null;
                $weeklyHours = (int) ($coeffRow->weekly_hours ?? 2);

                if ($pass === 2 && $weeklyHours < 3) {
                    continue;
                }
                if ($pass === 3 && $weeklyHours < 5) {
                    continue;
                }

                $teacherLoad = (int) ($teacherTotalLoad[$asn->teacher_id] ?? 1);

                if ($isMaternelle) {
                    $days = ['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI'];
                    $placeSlot($asn, $days, $slotPoolPrimaireCiCpCe, true);

                    continue;
                }

                $days = ['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI'];

                $placeSlot($asn, $days, $slotPoolSecondary1h, true, true);
            }
        }
    }

    /**
     * Garantit que toutes les matières du Primaire existent en base et retourne leur ID indexé par code.
     *
     * @return array<string, int>
     */
    private function ensurePrimaireSubjectsExist(): array
    {
        $definitions = [
            ['code' => 'MATH', 'name' => 'Mathématiques', 'category' => 'scientifique'],
            ['code' => 'ECM', 'name' => 'Éducation Civique et Morale (ECM)', 'category' => 'littéraire'],
            ['code' => 'EPS', 'name' => 'Éducation Physique et Sportive (EPS)', 'category' => 'sport'],
            ['code' => 'HIST_GEO', 'name' => 'Histoire - Géographie', 'category' => 'littéraire'],
            ['code' => 'LANG', 'name' => 'Langage', 'category' => 'littéraire'],
            ['code' => 'LECT', 'name' => 'Lecture', 'category' => 'littéraire'],
            ['code' => 'ECRIT', 'name' => 'Écriture', 'category' => 'littéraire'],
            ['code' => 'DICTEE', 'name' => 'Dictée', 'category' => 'littéraire'],
            ['code' => 'GRAM', 'name' => 'Grammaire', 'category' => 'littéraire'],
            ['code' => 'CONJ', 'name' => 'Conjugaison', 'category' => 'littéraire'],
            ['code' => 'ORTH', 'name' => 'Orthographe', 'category' => 'littéraire'],
            ['code' => 'VOCAB', 'name' => 'Vocabulaire', 'category' => 'littéraire'],
            ['code' => 'EXPR_ECR', 'name' => 'Expression écrite / Rédaction', 'category' => 'littéraire'],
            ['code' => 'RECIT', 'name' => 'Récitation / Chant', 'category' => 'littéraire'],
            ['code' => 'DESSIN', 'name' => 'Dessin / ASC', 'category' => 'littéraire'],
            ['code' => 'APP_TECH', 'name' => 'APP / Technologie', 'category' => 'scientifique'],
            ['code' => 'SCI_NAT', 'name' => 'Sciences naturelles', 'category' => 'scientifique'],
            ['code' => 'SCI_PHYS', 'name' => 'Sciences physiques', 'category' => 'scientifique'],
            ['code' => 'REMED', 'name' => 'Remédiation / Consolidation', 'category' => 'littéraire'],
            ['code' => 'EVAL_DIAG', 'name' => 'Évaluation diagnostique', 'category' => 'scientifique'],
        ];

        $ids = [];
        foreach ($definitions as $def) {
            $subject = Subject::firstOrCreate(['code' => $def['code']], $def);
            $ids[$def['code']] = (int) $subject->id;
        }

        return $ids;
    }

    /**
     * Emploi du temps exact CI (page 1 du PDF officiel).
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function getCiTemplate(): array
    {
        return [
            ['LUNDI', '08:00:00', '08:15:00', 'ECM'],
            ['LUNDI', '08:15:00', '08:45:00', 'LANG'],
            ['LUNDI', '08:45:00', '09:30:00', 'REMED'],
            ['LUNDI', '09:30:00', '10:00:00', 'LECT'],
            ['LUNDI', '10:30:00', '11:00:00', 'REMED'],
            ['LUNDI', '11:00:00', '11:30:00', 'LECT'],
            ['LUNDI', '11:30:00', '12:00:00', 'EPS'],
            ['LUNDI', '12:30:00', '13:00:00', 'LANG'],
            ['LUNDI', '13:00:00', '13:30:00', 'LECT'],
            ['LUNDI', '13:30:00', '14:00:00', 'ECRIT'],

            ['MARDI', '08:00:00', '08:15:00', 'ECM'],
            ['MARDI', '08:15:00', '08:45:00', 'LANG'],
            ['MARDI', '08:45:00', '09:30:00', 'MATH'],
            ['MARDI', '09:30:00', '10:00:00', 'LECT'],
            ['MARDI', '10:30:00', '11:00:00', 'LANG'],
            ['MARDI', '11:00:00', '11:30:00', 'LECT'],
            ['MARDI', '11:30:00', '12:00:00', 'DESSIN'],
            ['MARDI', '12:30:00', '13:00:00', 'LANG'],
            ['MARDI', '13:00:00', '13:30:00', 'REMED'],
            ['MARDI', '13:30:00', '14:00:00', 'LECT'],

            ['MERCREDI', '08:00:00', '08:15:00', 'LANG'],
            ['MERCREDI', '08:15:00', '08:45:00', 'MATH'],
            ['MERCREDI', '08:45:00', '09:30:00', 'LECT'],
            ['MERCREDI', '09:30:00', '10:00:00', 'APP_TECH'],
            ['MERCREDI', '10:30:00', '11:00:00', 'REMED'],
            ['MERCREDI', '11:00:00', '11:30:00', 'LECT'],
            ['MERCREDI', '11:30:00', '12:00:00', 'APP_TECH'],
            ['MERCREDI', '12:30:00', '13:00:00', 'LANG'],
            ['MERCREDI', '13:00:00', '13:30:00', 'MATH'],
            ['MERCREDI', '13:30:00', '14:00:00', 'LECT'],

            ['JEUDI', '08:00:00', '08:15:00', 'ECM'],
            ['JEUDI', '08:15:00', '08:45:00', 'LANG'],
            ['JEUDI', '08:45:00', '09:30:00', 'MATH'],
            ['JEUDI', '09:30:00', '10:00:00', 'LECT'],
            ['JEUDI', '10:30:00', '11:00:00', 'LANG'],
            ['JEUDI', '11:00:00', '11:30:00', 'LECT'],
            ['JEUDI', '11:30:00', '12:00:00', 'RECIT'],
            ['JEUDI', '12:30:00', '13:00:00', 'LANG'],
            ['JEUDI', '13:00:00', '13:30:00', 'ECRIT'],
            ['JEUDI', '13:30:00', '14:00:00', 'LECT'],

            ['VENDREDI', '08:00:00', '08:15:00', 'EPS'],
            ['VENDREDI', '08:15:00', '08:45:00', 'EVAL_DIAG'],
            ['VENDREDI', '08:45:00', '09:30:00', 'EVAL_DIAG'],
            ['VENDREDI', '09:30:00', '10:00:00', 'APP_TECH'],
            ['VENDREDI', '10:30:00', '11:00:00', 'LANG'],
            ['VENDREDI', '11:00:00', '11:30:00', 'LECT'],
            ['VENDREDI', '11:30:00', '12:00:00', 'RECIT'],
            ['VENDREDI', '12:30:00', '13:00:00', 'LANG'],
        ];
    }

    /**
     * Emploi du temps exact CP (page 2 du PDF officiel).
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function getCpTemplate(): array
    {
        return [
            ['LUNDI', '08:00:00', '08:15:00', 'ECM'],
            ['LUNDI', '08:15:00', '08:45:00', 'LANG'],
            ['LUNDI', '08:45:00', '09:30:00', 'REMED'],
            ['LUNDI', '09:30:00', '10:00:00', 'LECT'],
            ['LUNDI', '10:30:00', '11:00:00', 'LANG'],
            ['LUNDI', '11:00:00', '11:30:00', 'LECT'],
            ['LUNDI', '11:30:00', '12:00:00', 'EPS'],
            ['LUNDI', '12:30:00', '13:00:00', 'REMED'],
            ['LUNDI', '13:00:00', '13:30:00', 'ECRIT'],
            ['LUNDI', '13:30:00', '14:00:00', 'LECT'],

            ['MARDI', '08:00:00', '08:15:00', 'ECM'],
            ['MARDI', '08:15:00', '08:45:00', 'LANG'],
            ['MARDI', '08:45:00', '09:30:00', 'MATH'],
            ['MARDI', '09:30:00', '10:00:00', 'LECT'],
            ['MARDI', '10:30:00', '11:00:00', 'LANG'],
            ['MARDI', '11:00:00', '11:30:00', 'LECT'],
            ['MARDI', '11:30:00', '12:00:00', 'DESSIN'],
            ['MARDI', '12:30:00', '13:00:00', 'LANG'],
            ['MARDI', '13:00:00', '13:30:00', 'REMED'],
            ['MARDI', '13:30:00', '14:00:00', 'LECT'],

            ['MERCREDI', '08:00:00', '08:15:00', 'DICTEE'],
            ['MERCREDI', '08:15:00', '08:45:00', 'LANG'],
            ['MERCREDI', '08:45:00', '09:30:00', 'MATH'],
            ['MERCREDI', '09:30:00', '10:00:00', 'LECT'],
            ['MERCREDI', '10:30:00', '11:00:00', 'LANG'],
            ['MERCREDI', '11:00:00', '11:30:00', 'LECT'],
            ['MERCREDI', '11:30:00', '12:00:00', 'REMED'],
            ['MERCREDI', '12:30:00', '13:00:00', 'LANG'],
            ['MERCREDI', '13:00:00', '13:30:00', 'MATH'],
            ['MERCREDI', '13:30:00', '14:00:00', 'LANG'],

            ['JEUDI', '08:00:00', '08:15:00', 'ECM'],
            ['JEUDI', '08:15:00', '08:45:00', 'LANG'],
            ['JEUDI', '08:45:00', '09:30:00', 'MATH'],
            ['JEUDI', '09:30:00', '10:00:00', 'LECT'],
            ['JEUDI', '10:30:00', '11:00:00', 'LANG'],
            ['JEUDI', '11:00:00', '11:30:00', 'LECT'],
            ['JEUDI', '11:30:00', '12:00:00', 'EPS'],
            ['JEUDI', '12:30:00', '13:00:00', 'LANG'],
            ['JEUDI', '13:00:00', '13:30:00', 'LECT'],

            ['VENDREDI', '08:00:00', '08:15:00', 'LANG'],
            ['VENDREDI', '08:15:00', '08:45:00', 'EVAL_DIAG'],
            ['VENDREDI', '08:45:00', '09:30:00', 'EVAL_DIAG'],
            ['VENDREDI', '09:30:00', '10:00:00', 'APP_TECH'],
            ['VENDREDI', '10:30:00', '11:00:00', 'LANG'],
            ['VENDREDI', '11:00:00', '11:30:00', 'LECT'],
            ['VENDREDI', '11:30:00', '12:00:00', 'RECIT'],
            ['VENDREDI', '12:30:00', '13:00:00', 'EXPR_ECR'],
        ];
    }

    /**
     * Emploi du temps exact CE (page 3 du PDF officiel).
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function getCeTemplate(): array
    {
        return [
            ['LUNDI', '08:00:00', '08:15:00', 'ECM'],
            ['LUNDI', '08:15:00', '08:45:00', 'LANG'],
            ['LUNDI', '08:45:00', '09:30:00', 'MATH'],
            ['LUNDI', '09:30:00', '10:00:00', 'LECT'],
            ['LUNDI', '10:30:00', '11:00:00', 'GRAM'],
            ['LUNDI', '11:00:00', '11:30:00', 'SCI_NAT'],
            ['LUNDI', '11:30:00', '12:00:00', 'ECRIT'],
            ['LUNDI', '12:30:00', '13:00:00', 'ORTH'],
            ['LUNDI', '13:00:00', '13:30:00', 'REMED'],
            ['LUNDI', '13:30:00', '14:00:00', 'REMED'],

            ['MARDI', '08:00:00', '08:15:00', 'ECM'],
            ['MARDI', '08:15:00', '08:45:00', 'LANG'],
            ['MARDI', '08:45:00', '09:30:00', 'MATH'],
            ['MARDI', '09:30:00', '10:00:00', 'LECT'],
            ['MARDI', '10:30:00', '11:00:00', 'CONJ'],
            ['MARDI', '11:00:00', '11:30:00', 'HIST_GEO'],
            ['MARDI', '11:30:00', '12:00:00', 'RECIT'],
            ['MARDI', '12:30:00', '13:00:00', 'ORTH'],
            ['MARDI', '13:00:00', '13:30:00', 'ECRIT'],
            ['MARDI', '13:30:00', '14:00:00', 'REMED'],

            ['MERCREDI', '08:00:00', '08:15:00', 'ECM'],
            ['MERCREDI', '08:15:00', '08:45:00', 'LANG'],
            ['MERCREDI', '08:45:00', '09:30:00', 'MATH'],
            ['MERCREDI', '09:30:00', '10:00:00', 'LECT'],
            ['MERCREDI', '10:30:00', '11:00:00', 'DICTEE'],
            ['MERCREDI', '11:00:00', '11:30:00', 'HIST_GEO'],
            ['MERCREDI', '11:30:00', '12:00:00', 'EPS'],
            ['MERCREDI', '12:30:00', '13:00:00', 'LANG'],
            ['MERCREDI', '13:00:00', '13:30:00', 'MATH'],
            ['MERCREDI', '13:30:00', '14:00:00', 'LECT'],

            ['JEUDI', '08:00:00', '08:15:00', 'DICTEE'],
            ['JEUDI', '08:15:00', '08:45:00', 'LANG'],
            ['JEUDI', '08:45:00', '09:30:00', 'MATH'],
            ['JEUDI', '09:30:00', '10:00:00', 'LECT'],
            ['JEUDI', '10:30:00', '11:00:00', 'HIST_GEO'],
            ['JEUDI', '11:00:00', '11:30:00', 'REMED'],
            ['JEUDI', '11:30:00', '12:00:00', 'EPS'],
            ['JEUDI', '12:30:00', '13:00:00', 'SCI_PHYS'],
            ['JEUDI', '13:00:00', '13:30:00', 'APP_TECH'],

            ['VENDREDI', '08:00:00', '08:15:00', 'EVAL_DIAG'],
            ['VENDREDI', '08:15:00', '08:45:00', 'EVAL_DIAG'],
            ['VENDREDI', '08:45:00', '09:30:00', 'EPS'],
            ['VENDREDI', '09:30:00', '10:00:00', 'DESSIN'],
            ['VENDREDI', '10:30:00', '11:00:00', 'EXPR_ECR'],
            ['VENDREDI', '11:00:00', '11:30:00', 'HIST_GEO'],
            ['VENDREDI', '11:30:00', '12:00:00', 'RECIT'],
            ['VENDREDI', '12:30:00', '13:00:00', 'LANG'],
        ];
    }

    /**
     * Emploi du temps exact CM (page 4 du PDF officiel).
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private function getCmTemplate(): array
    {
        return [
            ['LUNDI', '08:00:00', '08:30:00', 'ECM'],
            ['LUNDI', '08:30:00', '09:30:00', 'REMED'],
            ['LUNDI', '09:30:00', '10:00:00', 'REMED'],
            ['LUNDI', '10:30:00', '11:15:00', 'VOCAB'],
            ['LUNDI', '11:15:00', '11:30:00', 'ECRIT'],
            ['LUNDI', '11:30:00', '12:00:00', 'DICTEE'],
            ['LUNDI', '12:30:00', '13:30:00', 'SCI_NAT'],
            ['LUNDI', '13:30:00', '14:00:00', 'LANG'],

            ['MARDI', '08:00:00', '08:30:00', 'CONJ'],
            ['MARDI', '08:30:00', '09:30:00', 'MATH'],
            ['MARDI', '09:30:00', '10:00:00', 'LECT'],
            ['MARDI', '10:30:00', '11:15:00', 'DICTEE'],
            ['MARDI', '11:15:00', '11:30:00', 'ECRIT'],
            ['MARDI', '11:30:00', '12:00:00', 'EPS'],
            ['MARDI', '12:30:00', '13:30:00', 'HIST_GEO'],
            ['MARDI', '13:30:00', '14:00:00', 'CONJ'],

            ['MERCREDI', '08:00:00', '08:30:00', 'ORTH'],
            ['MERCREDI', '08:30:00', '09:30:00', 'MATH'],
            ['MERCREDI', '09:30:00', '10:00:00', 'LECT'],
            ['MERCREDI', '10:30:00', '11:15:00', 'GRAM'],
            ['MERCREDI', '11:15:00', '11:30:00', 'EXPR_ECR'],
            ['MERCREDI', '12:30:00', '13:30:00', 'VOCAB'],
            ['MERCREDI', '13:30:00', '14:00:00', 'SCI_PHYS'],

            ['JEUDI', '08:00:00', '08:30:00', 'ECM'],
            ['JEUDI', '08:30:00', '09:30:00', 'MATH'],
            ['JEUDI', '09:30:00', '10:00:00', 'LECT'],
            ['JEUDI', '10:30:00', '11:15:00', 'GRAM'],
            ['JEUDI', '11:15:00', '11:30:00', 'DESSIN'],
            ['JEUDI', '11:30:00', '12:00:00', 'EPS'],
            ['JEUDI', '12:30:00', '13:30:00', 'HIST_GEO'],
            ['JEUDI', '13:30:00', '14:00:00', 'ORTH'],

            ['VENDREDI', '08:00:00', '08:30:00', 'EVAL_DIAG'],
            ['VENDREDI', '08:30:00', '09:30:00', 'EVAL_DIAG'],
            ['VENDREDI', '10:30:00', '11:15:00', 'EXPR_ECR'],
            ['VENDREDI', '11:15:00', '11:30:00', 'RECIT'],
            ['VENDREDI', '11:30:00', '12:00:00', 'ECRIT'],
            ['VENDREDI', '12:30:00', '13:30:00', 'APP_TECH'],
        ];
    }
}
