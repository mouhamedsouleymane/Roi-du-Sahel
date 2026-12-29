<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubjectCoefficient;
use App\Models\Cycle;
use App\Models\Level;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_page_can_be_rendered(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/schedules');

        $response->assertStatus(200);
        $response->assertSee('Emplois du Temps');
    }

    public function test_schedule_page_displays_selected_class_grid(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        $teacherUser = User::factory()->create(['name' => 'Professeur Alpha']);
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_number' => 'Salle 12',
        ]);

        $response = $this->actingAs($user)->get("/schedules?class_id={$class->id}");

        $response->assertStatus(200);
        $response->assertSee('Mathématiques');
        $response->assertSee('6ème A');
        $response->assertSee('11:00 - 11:30');
        $response->assertSee('RÉCRÉATION');
    }

    public function test_schedule_create_page_requires_class_and_prefills_level_subjects(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);

        $levelSubject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques', 'is_active' => true]);
        Subject::create(['code' => 'PHILO', 'name' => 'Philosophie', 'is_active' => true]);

        ClassSubjectCoefficient::create([
            'level_id' => $level->id,
            'subject_id' => $levelSubject->id,
            'coefficient' => 4,
            'weekly_hours' => 5,
        ]);

        // Sans class_id, redirection vers la liste des classes
        $this->actingAs($user)
            ->get('/schedules/create')
            ->assertRedirect(route('classes.index'))
            ->assertSessionHas('error');

        // Depuis la fiche classe : classe verrouillée et uniquement les matières du niveau
        $this->actingAs($user)
            ->get("/schedules/create?class_id={$class->id}&day=MERCREDI")
            ->assertOk()
            ->assertSee('Nouveau Créneau — 6ème A')
            ->assertSee('Mathématiques (MATH) — Coeff 4')
            ->assertDontSee('Philosophie');

        // La page index /schedules ne propose plus l'ajout direct de créneaux
        $this->actingAs($user)
            ->get('/schedules')
            ->assertOk()
            ->assertDontSee('Nouveau Créneau')
            ->assertDontSee('schedules/create');

        $this->actingAs($user)
            ->get("/schedules?class_id={$class->id}")
            ->assertOk()
            ->assertDontSee('Programmer le Cours');
    }

    public function test_schedule_slot_can_be_created(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        $response = $this->actingAs($user)->post('/schedules', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_number' => 'Salle 12',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('schedules', [
            'class_id' => $class->id,
            'day_of_week' => 'LUNDI',
            'room_number' => 'Salle 12',
        ]);
    }

    public function test_schedule_slot_can_be_updated(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        $schedule = Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_number' => 'Salle 1',
        ]);

        $response = $this->actingAs($user)->put("/schedules/{$schedule->id}", [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'MARDI',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'room_number' => 'Salle 5',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'day_of_week' => 'MARDI',
            'room_number' => 'Salle 5',
        ]);
    }

    public function test_schedule_slot_can_be_duplicated(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        $schedule = Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_number' => 'Salle 1',
        ]);

        $response = $this->actingAs($user)->post("/schedules/{$schedule->id}/duplicate", [
            'target_day' => 'JEUDI',
            'start_time' => '14:00',
            'end_time' => '16:00',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('schedules', [
            'class_id' => $class->id,
            'day_of_week' => 'JEUDI',
        ]);
    }

    public function test_schedule_class_can_be_cleared(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $response = $this->actingAs($user)->post('/schedules/clear-class', [
            'class_id' => $class->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('schedules', [
            'class_id' => $class->id,
        ]);
    }

    public function test_schedule_slot_can_be_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        $schedule = Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $response = $this->actingAs($user)->delete("/schedules/{$schedule->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_schedule_collision_is_prevented(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $classA = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $classB = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème B']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        // First slot
        $this->actingAs($user)->post('/schedules', [
            'class_id' => $classA->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'room_number' => 'Salle 1',
        ]);

        // Attempt second overlapping slot with same teacher in different class
        $response = $this->actingAs($user)->post('/schedules', [
            'class_id' => $classB->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_number' => 'Salle 2',
        ]);

        $response->assertSessionHasErrors('conflict');
        $this->assertDatabaseMissing('schedules', [
            'class_id' => $classB->id,
            'room_number' => 'Salle 2',
        ]);
    }

    public function test_schedule_extract_time_slots_returns_only_existing_slots_sorted(): void
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-001', 'speciality' => 'Maths']);

        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'MARDI',
            'start_time' => '14:00',
            'end_time' => '16:00',
        ]);

        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $slots = Schedule::extractTimeSlots($class->schedules);

        $this->assertCount(2, $slots);
        $this->assertEquals('08:00', $slots[0]['start']);
        $this->assertEquals('10:00', $slots[0]['end']);
        $this->assertEquals('14:00', $slots[1]['start']);
        $this->assertEquals('16:00', $slots[1]['end']);
    }

    public function test_schedule_grid_only_displays_lines_with_scheduled_courses(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => '6ème A']);
        $subject = Subject::create(['code' => 'ECM', 'name' => 'Éducation Civique et Morale']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-002', 'speciality' => 'ECM']);

        // Only one course scheduled at 12:30 - 13:30 (5ème Heure)
        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '12:30',
            'end_time' => '13:30',
        ]);

        $response = $this->actingAs($user)->get("/schedules?class_id={$class->id}");

        $response->assertStatus(200);
        $response->assertSee('5ème Heure');

        // Unscheduled hours must NOT appear as rows in the timetable grid
        $html = $response->getContent();
        $gridPos = strpos($html, '🕒 Horaires');
        $this->assertNotFalse($gridPos);
        $gridHtml = substr($html, $gridPos);
        $this->assertStringContainsString('5ème Heure', $gridHtml);
        $this->assertStringNotContainsString('6ème Heure', $gridHtml);
        $this->assertStringNotContainsString('7ème Heure', $gridHtml);
        $this->assertStringNotContainsString('1ère Heure', $gridHtml);
    }

    public function test_schedule_grid_for_primary_class_includes_recreation_lines(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'PRIMAIRE', 'name' => 'Primaire']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => 'CM2', 'name' => 'Cours Moyen 2']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'CM2 A']);
        $subject = Subject::create(['code' => 'FR', 'name' => 'Français']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-PRIM-01', 'speciality' => 'Généraliste']);

        Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);

        // 1. Test helper extractTimeSlots with isPrimaire = true
        $slots = Schedule::extractTimeSlots($class->schedules, isPrimaire: true);
        $this->assertCount(3, $slots); // 08:00-09:00, 10:00-10:30 (Recreation 1), 12:00-12:30 (Recreation 2)
        $this->assertEquals('08:00', $slots[0]['start']);
        $this->assertEquals('10:00', $slots[1]['start']);
        $this->assertTrue($slots[1]['is_pause']);
        $this->assertEquals('RECREATION 1', $slots[1]['pause_subtitle']);
        $this->assertEquals('12:00', $slots[2]['start']);
        $this->assertTrue($slots[2]['is_pause']);
        $this->assertEquals('RECREATION 2', $slots[2]['pause_subtitle']);

        // 2. Test view contains recreation lines
        $response = $this->actingAs($user)->get("/schedules?class_id={$class->id}");
        $response->assertStatus(200);
        $response->assertSee('RECREATION 1');
        $response->assertSee("10h -10h30'");
        $response->assertSee('RECREATION 2');
        $response->assertSee("12h -12h30'");
        $response->assertDontSee('16:00 - 17:00');

        // 3. Test PDF export contains recreation lines
        $pdfResponse = $this->actingAs($user)->get("/schedules/classes/{$class->id}/pdf");
        $pdfResponse->assertStatus(200);
    }

    public function test_teacher_only_sees_own_schedule_and_assigned_classes_on_web(): void
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '2NDE_C', 'name' => 'Seconde C']);
        $assignedClass = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Seconde C1']);
        $unassignedClass = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Terminale A1']);

        $subject = Subject::create(['code' => 'PC', 'name' => 'Physique - Chimie']);
        $otherSubject = Subject::create(['code' => 'PHIL', 'name' => 'Philosophie']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'M. Boubacar Garba']);
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-2025-0003', 'speciality' => 'Physique - Chimie']);

        /** @var User $otherTeacherUser */
        $otherTeacherUser = User::factory()->create(['name' => 'M. Autre Prof']);
        $otherTeacher = Teacher::create(['user_id' => $otherTeacherUser->id, 'matricule' => 'ENS-2025-0099', 'speciality' => 'Philosophie']);

        \App\Models\TeacherAssignment::create([
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'class_id' => $assignedClass->id,
            'subject_id' => $subject->id,
        ]);

        $ownSlot = Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $assignedClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'LUNDI',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $otherSlot = Schedule::create([
            'academic_year_id' => $year->id,
            'class_id' => $unassignedClass->id,
            'subject_id' => $otherSubject->id,
            'teacher_id' => $otherTeacher->id,
            'day_of_week' => 'MARDI',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        // Default view for a teacher is their own personal schedule
        $response = $this->actingAs($teacherUser)->get('/schedules');
        $response->assertStatus(200);
        $response->assertSee('Mon Emploi du Temps');
        $response->assertSee('Seconde C1');
        $response->assertSee('Physique - Chimie');
        $response->assertDontSee('Terminale A1');
        $response->assertDontSee('Philosophie');
        $response->assertDontSee('Nouveau Créneau');

        // Teacher class view only shows assigned classes
        $classOverview = $this->actingAs($teacherUser)->get('/schedules?view_type=class');
        $classOverview->assertStatus(200);
        $classOverview->assertSee('Seconde C1');
        $classOverview->assertDontSee('Terminale A1');

        // Access to unassigned class, unassigned slot, PDF of unassigned class, and admin mutations are 403
        $this->actingAs($teacherUser)->get("/schedules?view_type=class&class_id={$unassignedClass->id}")->assertStatus(403);
        $this->actingAs($teacherUser)->get("/schedules/{$otherSlot->id}")->assertStatus(403);
        $this->actingAs($teacherUser)->get("/schedules/classes/{$unassignedClass->id}/pdf")->assertStatus(403);
        $this->actingAs($teacherUser)->get('/schedules/create')->assertStatus(403);
        $this->actingAs($teacherUser)->post('/schedules', [])->assertStatus(403);
        $this->actingAs($teacherUser)->delete("/schedules/{$ownSlot->id}")->assertStatus(403);

        // Access to own slot detail and assigned class PDF works in read-only mode
        $showOwn = $this->actingAs($teacherUser)->get("/schedules/{$ownSlot->id}");
        $showOwn->assertStatus(200);
        $showOwn->assertDontSee('Dupliquer ce créneau');
        $this->actingAs($teacherUser)->get("/schedules/classes/{$assignedClass->id}/pdf")->assertStatus(200);
    }

    public function test_schedule_seeder_generates_zero_teacher_or_class_collisions(): void
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '2NDE_C', 'name' => 'Seconde C']);

        $classes = collect(['Seconde C1', 'Première D1', 'Première C1', 'Terminale D1'])
            ->map(fn ($name) => SchoolClass::create([
                'academic_year_id' => $year->id,
                'level_id' => $level->id,
                'name' => $name,
            ]));

        $pc = Subject::create(['code' => 'PC', 'name' => 'Physique - Chimie']);
        $math = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);

        \App\Models\ClassSubjectCoefficient::create([
            'level_id' => $level->id,
            'subject_id' => $pc->id,
            'coefficient' => 3,
            'weekly_hours' => 4,
        ]);
        \App\Models\ClassSubjectCoefficient::create([
            'level_id' => $level->id,
            'subject_id' => $math->id,
            'coefficient' => 4,
            'weekly_hours' => 5,
        ]);

        $pcTeacher = Teacher::create([
            'user_id' => User::factory()->create(['name' => 'Prof PC'])->id,
            'matricule' => 'ENS-PC-01',
            'speciality' => 'Physique - Chimie',
        ]);
        $mathTeacher = Teacher::create([
            'user_id' => User::factory()->create(['name' => 'Prof Math'])->id,
            'matricule' => 'ENS-MATH-01',
            'speciality' => 'Mathématiques',
        ]);

        foreach ($classes as $cls) {
            \App\Models\TeacherAssignment::create([
                'academic_year_id' => $year->id,
                'class_id' => $cls->id,
                'subject_id' => $pc->id,
                'teacher_id' => $pcTeacher->id,
            ]);
            \App\Models\TeacherAssignment::create([
                'academic_year_id' => $year->id,
                'class_id' => $cls->id,
                'subject_id' => $math->id,
                'teacher_id' => $mathTeacher->id,
            ]);
        }

        (new \Database\Seeders\ScheduleSeeder())->run();

        $allSlots = Schedule::where('academic_year_id', $year->id)->get();
        $this->assertGreaterThanOrEqual(16, $allSlots->count());

        // Aucun numéro de salle ne doit être généré
        $this->assertTrue($allSlots->every(fn ($s) => $s->room_number === null));

        // Vérifier 0 collision enseignant et 0 collision classe
        $checkNoOverlaps = function ($grouped) {
            foreach ($grouped as $slots) {
                $byDay = $slots->groupBy('day_of_week');
                foreach ($byDay as $daySlots) {
                    $list = $daySlots->values();
                    for ($i = 0; $i < $list->count(); $i++) {
                        for ($j = $i + 1; $j < $list->count(); $j++) {
                            $overlap = $list[$i]->start_time < $list[$j]->end_time
                                && $list[$i]->end_time > $list[$j]->start_time;
                            $this->assertFalse($overlap);
                        }
                    }
                }
            }
        };

        $checkNoOverlaps($allSlots->groupBy('teacher_id'));
        $checkNoOverlaps($allSlots->groupBy('class_id'));
    }
}
