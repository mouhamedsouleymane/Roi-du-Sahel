<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Level;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function createBaseData(): array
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

        $student = Student::create([
            'matricule' => 'RS-2025-0001',
            'first_name' => 'Amina',
            'last_name' => 'Moussa',
            'birth_date' => '2010-01-01',
            'birth_place' => 'Niamey',
            'gender' => 'F',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'enrollment_number' => 'INS-2025-0001',
            'enrollment_date' => '2025-09-15',
            'status' => 'VALIDE',
        ]);

        /** @var User $parentUser */
        $parentUser = User::factory()->create(['email' => 'parent@example.com']);
        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Moussa',
            'last_name' => 'Abdou',
            'phone_primary' => '90000000',
            'email' => 'parent@example.com',
            'relationship' => 'PERE',
        ]);

        $guardian->students()->attach($student->id, ['is_primary_contact' => true]);

        return compact('year', 'class', 'student', 'guardian', 'parentUser');
    }

    public function test_parent_portal_requires_authentication(): void
    {
        $response = $this->get('/parent-portal');
        $response->assertRedirect('/login');
    }

    public function test_parent_portal_can_be_rendered_by_authenticated_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/parent-portal');

        $response->assertStatus(200);
        $response->assertSee('Espace Parents');
    }

    public function test_parent_portal_displays_linked_child(): void
    {
        $data = $this->createBaseData();
        /** @var User $parentUser */
        $parentUser = $data['parentUser'];

        $response = $this->actingAs($parentUser)->get('/parent-portal');

        $response->assertStatus(200);
        $response->assertSee('Amina');
    }

    public function test_student_portal_requires_authentication(): void
    {
        $response = $this->get('/student-portal');
        $response->assertRedirect('/login');
    }

    public function test_student_portal_can_be_rendered_by_authenticated_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/student-portal');

        $response->assertStatus(200);
        $response->assertSee('Mon Espace Élève');
    }

    public function test_teacher_portal_requires_authentication(): void
    {
        $response = $this->get('/teacher-portal');
        $response->assertRedirect('/login');
    }

    public function test_teacher_portal_can_be_rendered_by_authenticated_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/teacher-portal');

        $response->assertStatus(200);
        $response->assertSee('Espace Enseignant');
    }

    public function test_teacher_portal_displays_assigned_classes_and_matricule(): void
    {
        $data = $this->createBaseData();

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create([
            'name' => 'Professeur Oumarou',
            'email' => 'oumarou@example.com',
        ]);

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2025-99',
            'speciality' => 'Mathématiques',
            'status' => 'ACTIF',
        ]);

        $subject = Subject::create([
            'code' => 'MATH',
            'name' => 'Mathématiques',
            'cycle_id' => $data['class']->level->cycle_id,
        ]);

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $data['class']->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $data['year']->id,
        ]);

        SchoolMessage::create([
            'sender_id' => null,
            'recipient_id' => $teacherUser->id,
            'category' => 'MESSAGE',
            'subject' => 'Note de service aux enseignants',
            'body' => 'Réunion pédagogique demain à 10h.',
            'is_from_school' => true,
            'is_broadcast' => false,
        ]);

        SchoolMessage::create([
            'sender_id' => null,
            'recipient_id' => null,
            'class_id' => $data['class']->id,
            'category' => 'ANNONCE',
            'subject' => 'Fermeture exceptionnelle',
            'body' => 'L\'établissement sera fermé vendredi.',
            'is_from_school' => true,
            'is_broadcast' => true,
        ]);

        $response = $this->actingAs($teacherUser)->get('/teacher-portal');

        $response->assertStatus(200);
        $response->assertSee('Professeur Oumarou');
        $response->assertSee('ENS-2025-99');
        $response->assertSee('6ème A');
        $response->assertSee('Mathématiques');
        $response->assertSee('Note de service aux enseignants');
        $response->assertSee('Fermeture exceptionnelle');
    }

    public function test_dashboard_redirects_teacher_to_teacher_portal(): void
    {
        Role::create(['name' => 'Enseignant']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacherUser->assignRole('Enseignant');

        $response = $this->actingAs($teacherUser)->get('/dashboard');

        $response->assertRedirect('/teacher-portal');
    }
}
