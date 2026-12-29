<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ApiToken;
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

class AttendanceNotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     year: AcademicYear,
     *     class: SchoolClass,
     *     student: Student,
     *     guardian: Guardian,
     *     parentUser: User,
     *     teacherUser: User,
     *     teacher: Teacher,
     *     subject: Subject
     * }
     */
    private function setupTestData(): array
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => 'TLE', 'name' => 'Terminale']);
        $class = SchoolClass::create(['academic_year_id' => $year->id, 'level_id' => $level->id, 'name' => 'Terminale A1']);

        // Élève
        $student = Student::create([
            'matricule' => 'RS-2025-0873',
            'first_name' => 'Abdou',
            'last_name' => 'Barazé',
            'birth_date' => '2008-05-12',
            'birth_place' => 'Niamey',
            'gender' => 'M',
        ]);

        // Inscription
        Enrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'enrollment_number' => 'INS-2025-0873',
            'enrollment_date' => '2025-09-15',
            'status' => 'VALIDE',
        ]);

        // Parent / Tuteur
        /** @var User $parentUser */
        $parentUser = User::factory()->create([
            'name' => 'Moussa Hassane',
            'email' => 'parent.moussa@roisdusahel.ne',
        ]);

        $guardian = Guardian::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Moussa',
            'last_name' => 'Hassane',
            'relationship' => 'Père',
            'phone_primary' => '+22796123456',
            'email' => 'parent.moussa@roisdusahel.ne',
        ]);

        // Lier l'élève au tuteur
        $guardian->students()->attach($student->id, ['is_primary_contact' => true]);

        // Enseignant
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create([
            'name' => 'Professeur Diallo',
            'email' => 'prof.diallo@roisdusahel.ne',
        ]);

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-2025-001',
            'first_name' => 'Professeur',
            'last_name' => 'Diallo',
            'speciality' => 'Français',
            'hire_date' => '2020-09-01',
            'status' => 'ACTIF',
        ]);

        $subject = Subject::firstOrCreate(
            ['code' => 'FRA'],
            ['name' => 'Français', 'is_active' => true]
        );

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $year->id,
        ]);

        return compact('year', 'class', 'student', 'guardian', 'parentUser', 'teacherUser', 'teacher', 'subject');
    }

    public function test_marking_student_absent_via_web_creates_automated_school_message_for_parent(): void
    {
        $data = $this->setupTestData();

        $response = $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                [
                    'student_id' => $data['student']->id,
                    'status' => 'ABSENT',
                    'reason' => 'Non justifiée',
                ],
            ],
        ]);

        $response->assertRedirect();

        // 1. Vérifier que la présence est enregistrée
        $this->assertDatabaseHas('attendances', [
            'student_id' => $data['student']->id,
            'class_id' => $data['class']->id,
            'status' => 'ABSENT',
        ]);

        // 2. Vérifier qu'un message automatique d'absence a été créé pour le tuteur
        $this->assertDatabaseHas('school_messages', [
            'guardian_id' => $data['guardian']->id,
            'recipient_id' => $data['parentUser']->id,
            'student_id' => $data['student']->id,
            'category' => 'ABSENCE',
            'is_from_school' => true,
            'is_automated' => true,
            'is_read' => false,
        ]);

        $message = SchoolMessage::where('guardian_id', $data['guardian']->id)->first();
        $this->assertNotNull($message);
        $this->assertStringContainsString('Abdou Barazé', $message->body);
        $this->assertStringContainsString('Terminale A1', $message->body);
        $this->assertStringContainsString('absent(e)', $message->body);
    }

    public function test_marking_student_absent_via_api_creates_automated_message_and_parent_fetches_it(): void
    {
        $data = $this->setupTestData();

        $teacherToken = ApiToken::createForUser($data['teacherUser']);
        $parentToken = ApiToken::createForUser($data['parentUser']);

        // Enseignant enregistre l'appel via l'API mobile
        $apiSaveResponse = $this->withHeader('Authorization', 'Bearer '.$teacherToken->token)
            ->postJson('/api/v1/attendances', [
                'class_id' => $data['class']->id,
                'attendance_date' => '2025-10-20',
                'attendances' => [
                    [
                        'student_id' => $data['student']->id,
                        'status' => 'ABSENT',
                        'reason' => 'Absence constatée',
                    ],
                ],
            ]);

        $apiSaveResponse->assertStatus(200);
        $apiSaveResponse->assertJson(['success' => true]);

        // Vérification de la création du message en DB
        $this->assertDatabaseHas('school_messages', [
            'guardian_id' => $data['guardian']->id,
            'recipient_id' => $data['parentUser']->id,
            'student_id' => $data['student']->id,
            'category' => 'ABSENCE',
        ]);

        // Parent se connecte à l'API mobile pour récupérer ses messages
        $apiMessagesResponse = $this->withHeader('Authorization', 'Bearer '.$parentToken->token)
            ->getJson('/api/v1/messages');

        $apiMessagesResponse->assertStatus(200);
        $apiMessagesResponse->assertJson([
            'success' => true,
            'unread_count' => 1,
        ]);

        $responseContent = $apiMessagesResponse->json();
        $this->assertCount(1, $responseContent['messages']);
        $this->assertEquals('ABSENCE', $responseContent['messages'][0]['category']);
        $this->assertTrue($responseContent['messages'][0]['is_from_school']);
        $this->assertTrue($responseContent['messages'][0]['is_automated']);
        $this->assertFalse($responseContent['messages'][0]['is_read']);
    }

    public function test_marking_student_present_does_not_create_school_message(): void
    {
        $data = $this->setupTestData();

        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                [
                    'student_id' => $data['student']->id,
                    'status' => 'PRESENT',
                ],
            ],
        ]);

        $this->assertDatabaseMissing('school_messages', [
            'guardian_id' => $data['guardian']->id,
            'student_id' => $data['student']->id,
        ]);
    }

    public function test_marking_student_retard_creates_retard_automated_message(): void
    {
        $data = $this->setupTestData();

        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                [
                    'student_id' => $data['student']->id,
                    'status' => 'RETARD',
                    'reason' => '15 minutes de retard',
                ],
            ],
        ]);

        $this->assertDatabaseHas('school_messages', [
            'guardian_id' => $data['guardian']->id,
            'student_id' => $data['student']->id,
            'category' => 'RETARD',
            'is_from_school' => true,
            'is_automated' => true,
        ]);
    }

    public function test_absence_message_is_never_visible_to_student_or_teacher_via_api(): void
    {
        $data = $this->setupTestData();

        // Créer un compte utilisateur pour l'élève
        /** @var User $studentUser */
        $studentUser = User::factory()->create([
            'name' => 'Abdou Barazé',
            'email' => 'abdou.baraze@roisdusahel.ne',
        ]);
        $data['student']->update(['user_id' => $studentUser->id]);

        // Déclencher une absence
        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                ['student_id' => $data['student']->id, 'status' => 'ABSENT'],
            ],
        ]);

        // 1. L'élève appelle l'API des messages -> Le message d'absence ne doit PAS apparaître
        $studentToken = ApiToken::createForUser($studentUser);
        $studentApiResponse = $this->withHeader('Authorization', 'Bearer '.$studentToken->token)
            ->getJson('/api/v1/messages');

        $studentApiResponse->assertStatus(200);
        $studentMessages = $studentApiResponse->json('messages');
        $this->assertCount(0, $studentMessages);
        $this->assertEquals(0, $studentApiResponse->json('unread_count'));

        // 2. L'enseignant appelle l'API des messages -> Le message d'absence ne doit PAS apparaître
        $teacherToken = ApiToken::createForUser($data['teacherUser']);
        $teacherApiResponse = $this->withHeader('Authorization', 'Bearer '.$teacherToken->token)
            ->getJson('/api/v1/messages');

        $teacherApiResponse->assertStatus(200);
        $teacherMessages = $teacherApiResponse->json('messages');
        $this->assertCount(0, $teacherMessages);

        // 3. Le parent de l'élève appelle l'API des messages -> Le message d'absence APPARAÎT bien
        $parentToken = ApiToken::createForUser($data['parentUser']);
        $parentApiResponse = $this->withHeader('Authorization', 'Bearer '.$parentToken->token)
            ->getJson('/api/v1/messages');

        $parentApiResponse->assertStatus(200);
        $parentMessages = $parentApiResponse->json('messages');
        $this->assertCount(1, $parentMessages);
        $this->assertEquals('ABSENCE', $parentMessages[0]['category']);

        // 4. L'administration (Super Admin) appelle l'API -> Le message d'absence APPARAÎT bien
        Role::firstOrCreate(['name' => 'Super Admin']);
        /** @var User $adminUser */
        $adminUser = User::factory()->create();
        $adminUser->assignRole('Super Admin');

        $adminToken = ApiToken::createForUser($adminUser);
        $adminApiResponse = $this->withHeader('Authorization', 'Bearer '.$adminToken->token)
            ->getJson('/api/v1/messages');

        $adminApiResponse->assertStatus(200);
        $adminMessages = $adminApiResponse->json('messages');
        $this->assertCount(1, $adminMessages);
    }

    public function test_other_parent_cannot_see_absence_message_of_different_student(): void
    {
        $data = $this->setupTestData();

        // Créer un autre parent avec un autre enfant
        /** @var User $otherParentUser */
        $otherParentUser = User::factory()->create(['email' => 'other.parent@example.com']);
        $otherGuardian = Guardian::create([
            'user_id' => $otherParentUser->id,
            'first_name' => 'Fatima',
            'last_name' => 'Amadou',
            'phone_primary' => '+22790998877',
            'email' => 'other.parent@example.com',
        ]);
        $otherStudent = Student::create([
            'matricule' => 'RS-2025-9999',
            'first_name' => 'Autre',
            'last_name' => 'Eleve',
            'birth_date' => '2008-01-01',
            'gender' => 'F',
        ]);
        $otherGuardian->students()->attach($otherStudent->id);

        // Déclencher une absence pour Abdou Barazé (enfant du 1er parent)
        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                ['student_id' => $data['student']->id, 'status' => 'ABSENT'],
            ],
        ]);

        // L'autre parent ne doit voir AUCUN message
        $otherParentToken = ApiToken::createForUser($otherParentUser);
        $response = $this->withHeader('Authorization', 'Bearer '.$otherParentToken->token)
            ->getJson('/api/v1/messages');

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('messages'));
        $this->assertEquals(0, $response->json('unread_count'));
    }

    public function test_web_messages_page_strictly_isolates_absence_to_parent_and_admin(): void
    {
        $data = $this->setupTestData();

        // Créer un compte élève
        /** @var User $studentUser */
        $studentUser = User::factory()->create();
        $data['student']->update(['user_id' => $studentUser->id]);

        // Déclencher l'absence
        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                ['student_id' => $data['student']->id, 'status' => 'ABSENT'],
            ],
        ]);

        // 1. Le parent consulte /messages sur le Web -> Voit l'absence de son enfant
        $parentWebResponse = $this->actingAs($data['parentUser'])->get('/messages');
        $parentWebResponse->assertStatus(200);
        $parentWebResponse->assertSee('Absence de Abdou');

        // 2. L'élève consulte /messages sur le Web -> Ne voit PAS l'absence
        $studentWebResponse = $this->actingAs($studentUser)->get('/messages');
        $studentWebResponse->assertStatus(200);
        $studentWebResponse->assertDontSee('Absence de Abdou');

        // 3. L'enseignant consulte /messages sur le Web -> Ne voit PAS l'absence
        $teacherWebResponse = $this->actingAs($data['teacherUser'])->get('/messages');
        $teacherWebResponse->assertStatus(200);
        $teacherWebResponse->assertDontSee('Absence de Abdou');

        // 4. L'administration (Directeur) consulte /messages sur le Web -> Ne voit PAS l'absence dans le chat pour ne pas l'encombrer
        Role::firstOrCreate(['name' => 'Directeur']);
        /** @var User $directorUser */
        $directorUser = User::factory()->create();
        $directorUser->assignRole('Directeur');

        $directorWebResponse = $this->actingAs($directorUser)->get('/messages');
        $directorWebResponse->assertStatus(200);
        $directorWebResponse->assertDontSee('Absence de Abdou');
    }

    public function test_teacher_mobile_dashboard_and_grades_api_return_complete_pedagogical_data(): void
    {
        $data = $this->setupTestData();

        $teacherToken = ApiToken::createForUser($data['teacherUser']);

        // 1. Vérifier le tableau de bord mobile enseignant (/api/v1/dashboard)
        $dashRes = $this->withHeader('Authorization', 'Bearer '.$teacherToken->token)
            ->getJson('/api/v1/dashboard');

        $dashRes->assertStatus(200);
        $dashRes->assertJson([
            'success' => true,
            'role' => 'teacher',
            'stats' => [
                'classes_count' => 1,
                'subjects_count' => 1,
                'total_students' => 1,
            ],
        ]);
        $this->assertNotEmpty($dashRes->json('assigned_classes'));
        $this->assertEquals(1, $dashRes->json('assigned_classes.0.students_count'));

        // 2. Vérifier l'endpoint /api/v1/grades pour l'enseignant
        $gradesRes = $this->withHeader('Authorization', 'Bearer '.$teacherToken->token)
            ->getJson('/api/v1/grades');

        $gradesRes->assertStatus(200);
        $gradesRes->assertJson([
            'success' => true,
            'role' => 'teacher',
        ]);
        $this->assertNotEmpty($gradesRes->json('assigned_classes'));
    }

    public function test_whatsapp_web_messaging_separates_direct_conversations_and_supports_ajax_flow(): void
    {
        $data = $this->setupTestData();

        Role::firstOrCreate(['name' => 'Directeur']);
        /** @var User $directorUser */
        $directorUser = User::factory()->create(['name' => 'Directeur CSP']);
        $directorUser->assignRole('Directeur');

        // 1. Déclencher une absence -> message auto créé en BDD mais exclu de la discussion WhatsApp
        $this->actingAs($data['teacherUser'])->post('/attendances', [
            'class_id' => $data['class']->id,
            'attendance_date' => '2025-10-20',
            'attendances' => [
                ['student_id' => $data['student']->id, 'status' => 'ABSENT'],
            ],
        ]);

        // 2. Vérifier le JSON côté Directeur : l'absence automatique n'apparaît pas dans la discussion
        $adminJson = $this->actingAs($directorUser)
            ->getJson('/messages?json=1')
            ->assertStatus(200)
            ->json();

        $this->assertEquals(0, $adminJson['stats']['unread']);
        $guardianDisc = collect($adminJson['discussions'])->firstWhere('id', 'guardian_'.$data['guardian']->id);
        if ($guardianDisc) {
            $this->assertCount(0, $guardianDisc['messages']);
        }

        // 3. Le parent envoie un vrai message direct en AJAX -> Le Directeur a maintenant 1 non-lu
        $parentSend = $this->actingAs($data['parentUser'])
            ->postJson('/messages', [
                'body' => 'Bonjour Monsieur le Directeur, je viens justifier l\'absence.',
                'conversation' => 'guardian_'.$data['guardian']->id,
            ])
            ->assertStatus(200)
            ->json();

        $this->assertTrue($parentSend['success']);
        $this->assertEquals('guardian_'.$data['guardian']->id, $parentSend['discussion_id']);

        $adminJsonAfterReply = $this->actingAs($directorUser)
            ->getJson('/messages?json=1')
            ->assertStatus(200)
            ->json();

        $this->assertEquals(1, $adminJsonAfterReply['stats']['unread']);

        // 4. Le Directeur ouvre la discussion -> markConversationRead remet le compteur non-lu à 0
        $this->actingAs($directorUser)
            ->postJson('/messages/conversation-read', [
                'conversation' => 'guardian_'.$data['guardian']->id,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $adminJsonAfterRead = $this->actingAs($directorUser)
            ->getJson('/messages?json=1')
            ->assertStatus(200)
            ->json();

        $this->assertEquals(0, $adminJsonAfterRead['stats']['unread']);
    }
}
