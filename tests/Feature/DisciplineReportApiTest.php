<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ApiToken;
use App\Models\Cycle;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisciplineReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_report_student_indiscipline_to_administration(): void
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '2NDE', 'name' => 'Seconde']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Seconde C1']);

        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['name' => 'Moussa Garba']);
        Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2025-0012',
            'speciality' => 'Physique - Chimie',
            'status' => 'ACTIF',
        ]);

        $student = Student::create([
            'matricule' => 'RS-2025-0027',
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
            'email' => 'parent.amadou@example.com',
        ]);
        $student->guardians()->attach($guardian->id);

        Enrollment::create([
            'enrollment_number' => 'ENR-2025-0001',
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
            'enrollment_date' => now(),
            'status' => 'VALIDE',
        ]);

        $token = ApiToken::create([
            'user_id' => $teacherUser->id,
            'name' => 'Mobile App',
            'token' => 'test-token-discipline-123456',
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->withToken('test-token-discipline-123456')->postJson('/api/v1/discipline/report', [
            'student_id' => $student->id,
            'class_id' => $class->id,
            'incident_type' => 'Perturbation répétée du cours',
            'gravity' => 'Moyenne',
            'description' => "L'élève perturbe continuellement le cours de physique malgré deux avertissements verbaux.",
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'student_id' => $student->id,
                    'student_name' => 'Fati Amadou',
                    'class_name' => 'Seconde C1',
                    'category' => 'DISCIPLINE',
                ],
            ]);

        $this->assertDatabaseHas('school_messages', [
            'sender_id' => $teacherUser->id,
            'recipient_id' => null,
            'guardian_id' => null,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'category' => 'DISCIPLINE',
            'is_from_school' => false,
        ]);

        $message = SchoolMessage::where('student_id', $student->id)->where('category', 'DISCIPLINE')->first();
        $this->assertNotNull($message);
        $this->assertNull($message->guardian_id);
        $this->assertStringContainsString('Moussa Garba', $message->body);
        $this->assertStringContainsString('Perturbation répétée du cours', $message->body);
        $this->assertStringContainsString('Moyenne', $message->subject);

        // Vérifier que le parent ne voit PAS le signalement interne dans son API messages
        /** @var User $guardianUser */
        $guardianUser = User::factory()->create(['name' => 'Amadou Hamadou']);
        $guardian->update(['user_id' => $guardianUser->id]);
        ApiToken::create([
            'user_id' => $guardianUser->id,
            'name' => 'Parent Mobile',
            'token' => 'test-token-parent-discipline',
            'expires_at' => now()->addDays(7),
        ]);

        $parentMsgs = $this->withToken('test-token-parent-discipline')->getJson('/api/v1/messages');
        $parentMsgs->assertStatus(200)
            ->assertJson(['success' => true, 'role' => 'parent']);
        $this->assertEmpty($parentMsgs->json('messages'));

        // Vérifier que l'enseignant voit son propre signalement via /api/v1/messages avec is_mine = true
        $teacherMsgs = $this->withToken('test-token-discipline-123456')->getJson('/api/v1/messages');
        $teacherMsgs->assertStatus(200)
            ->assertJson([
                'success' => true,
                'role' => 'teacher',
            ]);
        $this->assertCount(1, $teacherMsgs->json('messages'));
        $this->assertTrue($teacherMsgs->json('messages.0.is_mine'));
        $this->assertEquals('teacher', $teacherMsgs->json('messages.0.sender_role'));
    }
}
