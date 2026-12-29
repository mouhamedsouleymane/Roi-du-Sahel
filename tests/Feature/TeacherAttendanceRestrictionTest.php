<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherAttendanceRestrictionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_only_see_assigned_classes_in_attendance_register(): void
    {
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $cycleCollege = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        $levelCollege = Level::create(['cycle_id' => $cycleCollege->id, 'code' => '6EME', 'name' => 'Sixième']);
        $classCollege = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $levelCollege->id, 'name' => '6ème A']);

        $cycleLycee = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $levelLycee = Level::create(['cycle_id' => $cycleLycee->id, 'code' => '2NDE', 'name' => 'Seconde']);
        $classAssigned = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $levelLycee->id, 'name' => 'Seconde C1']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'M. Boubacar Garba']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2026-0001',
            'speciality' => 'Physique - Chimie',
            'status' => 'ACTIF',
        ]);

        $subject = Subject::create(['name' => 'Physique - Chimie', 'code' => 'PC']);

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $classAssigned->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $year->id,
        ]);

        // Connecté en tant qu'enseignant
        $response = $this->actingAs($teacherUser)->get('/attendances');

        $response->assertStatus(200);
        $response->assertSee('Seconde C1');
        $response->assertDontSee('6ème A');
    }

    public function test_teacher_cannot_view_unassigned_class_attendance_sheets(): void
    {
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '2NDE', 'name' => 'Seconde']);
        $classAssigned = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Seconde C1']);
        $classOther = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Seconde A1']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'M. Boubacar Garba']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2026-0001',
            'speciality' => 'Physique - Chimie',
            'status' => 'ACTIF',
        ]);

        $subject = Subject::create(['name' => 'Physique - Chimie', 'code' => 'PC']);

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $classAssigned->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $year->id,
        ]);

        // Classe assignée -> 200
        $this->actingAs($teacherUser)
            ->get('/attendances/class?class_id=' . $classAssigned->id)
            ->assertStatus(200);

        // Classe non assignée -> 403 Forbidden
        $this->actingAs($teacherUser)
            ->get('/attendances/class?class_id=' . $classOther->id)
            ->assertStatus(403);
    }

    public function test_teacher_can_report_student_indiscipline_from_web_portal(): void
    {
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '2NDE', 'name' => 'Seconde']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Seconde C1']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'M. Boubacar Garba']);
        Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2026-0001',
            'speciality' => 'Physique - Chimie',
            'status' => 'ACTIF',
        ]);

        $student = Student::create([
            'matricule' => 'RS-2026-0027',
            'first_name' => 'Fati',
            'last_name' => 'Amadou',
            'birth_date' => '2008-05-12',
            'gender' => 'F',
            'status' => 'ACTIF',
        ]);

        $guardian = Guardian::create([
            'first_name' => 'Amadou',
            'last_name' => 'Hamadou',
            'phone_primary' => '+22790000001',
            'email' => 'parent.web@example.com',
        ]);
        $student->guardians()->attach($guardian->id);

        Enrollment::create([
            'enrollment_number' => 'ENR-2026-0027',
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'enrollment_date' => now(),
            'status' => 'VALIDE',
        ]);

        $response = $this->actingAs($teacherUser)->post('/teacher/report-discipline', [
            'student_id' => $student->id,
            'class_id' => $class->id,
            'incident_type' => 'Insolence / Manque de respect',
            'gravity' => 'Élevée',
            'description' => "Refus caractérisé d'obtempérer et insolence répétée en classe de physique.",
        ]);

        $response->assertSessionHas('status');

        $this->assertDatabaseHas('school_messages', [
            'sender_id' => $teacherUser->id,
            'recipient_id' => null,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'category' => 'DISCIPLINE',
        ]);

        $msg = SchoolMessage::where('student_id', $student->id)->where('category', 'DISCIPLINE')->first();
        $this->assertNotNull($msg);
        $this->assertStringContainsString('Élevée', $msg->subject);
        $this->assertStringContainsString('M. Boubacar Garba', $msg->body);
    }
}
