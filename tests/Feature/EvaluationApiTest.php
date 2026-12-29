<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Level;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationApiTest extends TestCase
{
    use RefreshDatabase;

    private function createData(): array
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $period = Period::create([
            'academic_year_id' => $year->id,
            'name' => '1er Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 1,
            'start_date' => '2025-09-15',
            'end_date' => '2025-12-20',
            'is_closed' => false,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '1ERE', 'name' => 'Première']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Première D1']);
        $subject = Subject::create(['name' => 'Physique - Chimie', 'code' => 'PC']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'Professeur Salifou']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2025-0088',
            'speciality' => 'Physique - Chimie',
            'status' => 'ACTIF',
        ]);

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $year->id,
        ]);

        $studentA = Student::create([
            'matricule' => 'RS-2025-0010',
            'first_name' => 'Bilal',
            'last_name' => 'Barkire',
            'birth_date' => '2008-05-10',
            'birth_place' => 'Niamey',
            'gender' => 'M',
            'status' => 'ACTIF',
        ]);
        Enrollment::create([
            'student_id' => $studentA->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'enrollment_number' => 'INS-2025-0010',
            'enrollment_date' => '2025-09-15',
            'status' => 'VALIDE',
        ]);

        $studentB = Student::create([
            'matricule' => 'RS-2025-0020',
            'first_name' => 'Fati',
            'last_name' => 'Almoustapha',
            'birth_date' => '2008-08-14',
            'birth_place' => 'Niamey',
            'gender' => 'F',
            'status' => 'ACTIF',
        ]);
        Enrollment::create([
            'student_id' => $studentB->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'enrollment_number' => 'INS-2025-0020',
            'enrollment_date' => '2025-09-15',
            'status' => 'VALIDE',
        ]);

        $evaluation = Evaluation::create([
            'period_id' => $period->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'title' => 'Devoir Surveillé N°1',
            'type' => 'DEVOIR',
            'max_score' => 20,
            'coefficient' => 1,
            'evaluation_date' => '2025-10-15',
        ]);

        Grade::create([
            'evaluation_id' => $evaluation->id,
            'student_id' => $studentA->id,
            'score' => 14.5,
            'is_absent' => false,
            'comment' => 'Bon travail',
        ]);

        Grade::create([
            'evaluation_id' => $evaluation->id,
            'student_id' => $studentB->id,
            'score' => 17.0,
            'is_absent' => false,
            'comment' => 'Excellent',
        ]);

        $token = ApiToken::create([
            'user_id' => $teacherUser->id,
            'name' => 'Mobile App',
            'token' => 'eval-test-token-654321',
            'expires_at' => now()->addDays(30),
        ]);

        return compact('year', 'period', 'class', 'subject', 'teacher', 'teacherUser', 'studentA', 'studentB', 'evaluation', 'token');
    }

    public function test_teacher_can_fetch_evaluation_details_and_grades_in_alphabetical_order(): void
    {
        $data = $this->createData();

        $response = $this->withToken($data['token']->token)
            ->getJson('/api/v1/evaluations/' . $data['evaluation']->id);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'evaluation' => [
                'id' => $data['evaluation']->id,
                'title' => 'Devoir Surveillé N°1',
                'class_name' => 'Première D1',
                'subject_name' => 'Physique - Chimie',
                'stats' => [
                    'total_students' => 2,
                    'graded_count' => 2,
                    'absent_count' => 0,
                    'class_average' => 15.75,
                ],
            ],
        ]);

        // Vérifier l'ordre alphabétique : Almoustapha Fati en premier, puis Barkire Bilal
        $students = $response->json('evaluation.students');
        $this->assertCount(2, $students);
        $this->assertEquals('Almoustapha Fati', $students[0]['name']);
        $this->assertEquals(17.0, $students[0]['score']);
        $this->assertEquals('Barkire Bilal', $students[1]['name']);
        $this->assertEquals(14.5, $students[1]['score']);
    }

    public function test_teacher_can_update_evaluation_grades(): void
    {
        $data = $this->createData();

        $payload = [
            'title' => 'Devoir Surveillé N°1 - Corrigé',
            'grades' => [
                [
                    'student_id' => $data['studentA']->id,
                    'score' => 16.0,
                    'is_absent' => false,
                    'comment' => 'Progression constatée',
                ],
                [
                    'student_id' => $data['studentB']->id,
                    'score' => null,
                    'is_absent' => true,
                    'comment' => 'Absent justifié',
                ],
            ],
        ];

        $response = $this->withToken($data['token']->token)
            ->postJson('/api/v1/evaluations/' . $data['evaluation']->id . '/grades', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('evaluations', [
            'id' => $data['evaluation']->id,
            'title' => 'Devoir Surveillé N°1 - Corrigé',
        ]);

        $this->assertDatabaseHas('grades', [
            'evaluation_id' => $data['evaluation']->id,
            'student_id' => $data['studentA']->id,
            'score' => 16.0,
        ]);

        $this->assertDatabaseHas('grades', [
            'evaluation_id' => $data['evaluation']->id,
            'student_id' => $data['studentB']->id,
            'is_absent' => 1,
        ]);
    }
}
