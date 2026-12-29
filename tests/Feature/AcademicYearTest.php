<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ApiToken;
use App\Models\Cycle;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\FeeType;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Level;
use App\Models\Period;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_years_page_can_be_rendered(): void
    {
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get('/academic-years');

        $response->assertStatus(200);
        $response->assertSee('2025-2026');
    }

    public function test_academic_year_create_page_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/academic-years/create')->assertStatus(200);
    }

    public function test_academic_year_can_be_created(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/academic-years', [
            'name' => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date' => '2027-06-30',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('academic_years', [
            'name' => '2026-2027',
            'is_active' => true,
        ]);
    }

    public function test_academic_year_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
        ]);

        $response = $this->actingAs($user)->post('/academic-years', [
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_academic_year_end_date_must_be_after_start_date(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/academic-years', [
            'name' => '2026-2027',
            'start_date' => '2026-09-15',
            'end_date' => '2026-01-01',
        ]);

        $response->assertSessionHasErrors('end_date');
    }

    public function test_academic_year_show_page_can_be_rendered(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
        ]);

        $this->actingAs($user)->get("/academic-years/{$year->id}")->assertStatus(200)->assertSee('2025-2026');
    }

    public function test_academic_year_can_be_updated(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
        ]);

        $response = $this->actingAs($user)->put("/academic-years/{$year->id}", [
            'name' => '2025-2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-07-01',
            'description' => 'Mise à jour',
        ]);

        $response->assertRedirect('/academic-years');
        $this->assertDatabaseHas('academic_years', [
            'id' => $year->id,
            'description' => 'Mise à jour',
        ]);
    }

    public function test_academic_year_can_be_activated(): void
    {
        $user = User::factory()->create();
        $year1 = AcademicYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-09-15',
            'end_date' => '2025-06-30',
            'is_active' => true,
        ]);
        $year2 = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year2->id}/activate");

        $response->assertRedirect('/academic-years');
        $this->assertFalse($year1->fresh()->is_active);
        $this->assertTrue($year2->fresh()->is_active);
    }

    public function test_academic_year_can_be_closed(): void
    {
        $user = User::factory()->create();
        $year1 = AcademicYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-09-15',
            'end_date' => '2025-06-30',
            'is_active' => true,
        ]);
        $year2 = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year2->id}/toggle-close");

        $response->assertRedirect('/academic-years');
        $this->assertTrue($year2->fresh()->is_closed);
    }

    public function test_active_academic_year_cannot_be_closed(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close");

        $response->assertRedirect('/academic-years');
        $response->assertSessionHas('error');
        $this->assertFalse($year->fresh()->is_closed);
    }

    public function test_active_academic_year_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-09-15',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$year->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    public function test_inactive_academic_year_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2023-2024',
            'start_date' => '2023-09-15',
            'end_date' => '2024-06-30',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$year->id}");

        $response->assertRedirect('/academic-years');
        $this->assertDatabaseMissing('academic_years', ['id' => $year->id]);
    }

    public function test_academic_year_cannot_be_deleted_before_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(9)->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$year->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    public function test_academic_year_cannot_be_deleted_on_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$year->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    public function test_academic_year_can_be_deleted_after_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$year->id}");

        $response->assertRedirect('/academic-years');
        $this->assertDatabaseMissing('academic_years', ['id' => $year->id]);
    }

    public function test_delete_button_is_disabled_while_the_academic_year_is_still_in_progress(): void
    {
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(9)->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get('/academic-years');

        $response->assertOk();
        $response->assertSee('cursor-not-allowed', false);
        $response->assertDontSee('value="DELETE"', false);
    }

    public function test_delete_button_is_available_once_the_academic_year_has_ended(): void
    {
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2024-2025',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get('/academic-years');

        $response->assertOk();
        $response->assertSee('value="DELETE"', false);
        $response->assertDontSee('cursor-not-allowed', false);
    }

    public function test_academic_year_cannot_be_closed_before_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(9)->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close");

        $response->assertSessionHas('error');
        $this->assertFalse($year->fresh()->is_closed);
    }

    public function test_academic_year_cannot_be_closed_on_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close");

        $response->assertSessionHas('error');
        $this->assertFalse($year->fresh()->is_closed);
    }

    public function test_academic_year_can_be_closed_after_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close");

        $response->assertRedirect('/academic-years');
        $this->assertTrue($year->fresh()->is_closed);
    }

    public function test_closed_academic_year_can_be_reopened_before_its_end_date(): void
    {
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(9)->toDateString(),
            'is_active' => false,
            'is_closed' => true,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close");

        $response->assertRedirect('/academic-years');
        $this->assertFalse($year->fresh()->is_closed);
    }

    public function test_close_button_is_disabled_while_the_academic_year_is_still_in_progress(): void
    {
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonths(9)->toDateString(),
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get('/academic-years');

        $response->assertOk();
        $response->assertSee('Impossible de clôturer', false);
        $response->assertDontSee('toggle-close', false);
    }

    public function test_guest_cannot_access_academic_years(): void
    {
        $this->get('/academic-years')->assertRedirect('/login');
    }

    public function test_closed_academic_year_cannot_be_activated(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
            'is_closed' => false,
        ]);
        $closedYear = AcademicYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-10-01',
            'end_date' => '2025-06-30',
            'is_active' => false,
            'is_closed' => true,
        ]);

        $response = $this->actingAs($user)->patch("/academic-years/{$closedYear->id}/activate");
        $response->assertRedirect('/academic-years');
        $response->assertSessionHas('error');
        $this->assertFalse($closedYear->fresh()->is_active);
    }

    public function test_web_and_mobile_api_strictly_return_only_active_academic_year_data(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create();

        $oldYear = AcademicYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-10-01',
            'end_date' => '2025-06-30',
            'is_active' => false,
            'is_closed' => true,
        ]);

        $activeYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
            'is_closed' => false,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège', 'is_active' => true]);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième', 'order_index' => 1]);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques', 'is_active' => true]);
        $feeType = FeeType::create(['code' => 'SCOLARITE', 'name' => 'Frais de scolarité', 'is_recurring' => true, 'is_active' => true]);

        $teacherUser = User::factory()->create(['name' => 'Prof Test']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-ISO-01',
            'speciality' => 'Mathématiques',
            'status' => 'ACTIF',
        ]);

        // --- Données de l'ancienne année (2024-2025) ---
        $oldPeriod = Period::create([
            'academic_year_id' => $oldYear->id,
            'name' => '1er Semestre Archive',
            'type' => 'SEMESTRE',
            'order' => 1,
            'start_date' => '2024-10-01',
            'end_date' => '2025-02-15',
            'is_closed' => true,
        ]);
        $oldClass = SchoolClass::create([
            'academic_year_id' => $oldYear->id,
            'level_id' => $level->id,
            'name' => 'Classe Archive 2024',
            'capacity' => 40,
        ]);
        $oldStudent = Student::create([
            'matricule' => 'MAT-OLD-2024',
            'first_name' => 'Ancien',
            'last_name' => 'Diplome',
            'gender' => 'M',
            'birth_date' => '2011-01-10',
            'birth_place' => 'Niamey',
            'status' => 'ACTIF',
        ]);
        $oldEnrollment = Enrollment::create([
            'student_id' => $oldStudent->id,
            'class_id' => $oldClass->id,
            'academic_year_id' => $oldYear->id,
            'enrollment_number' => 'INS-2024-0001',
            'type' => 'NOUVEAU',
            'status' => 'VALIDE',
            'enrollment_date' => '2024-10-02',
        ]);
        $oldEval = Evaluation::create([
            'teacher_id' => $teacher->id,
            'period_id' => $oldPeriod->id,
            'class_id' => $oldClass->id,
            'subject_id' => $subject->id,
            'title' => 'Devoir Archive 2024',
            'type' => 'DEVOIR',
            'max_score' => 20,
            'coefficient' => 2,
            'evaluation_date' => '2024-11-15',
        ]);
        Grade::create([
            'evaluation_id' => $oldEval->id,
            'student_id' => $oldStudent->id,
            'score' => 11.0,
            'is_absent' => false,
        ]);
        ReportCard::create([
            'student_id' => $oldStudent->id,
            'class_id' => $oldClass->id,
            'period_id' => $oldPeriod->id,
            'general_average' => 11.0,
            'rank' => 1,
            'appreciation' => 'Archive 2024',
        ]);
        Invoice::create([
            'invoice_number' => 'FAC-OLD-2024',
            'student_id' => $oldStudent->id,
            'enrollment_id' => $oldEnrollment->id,
            'academic_year_id' => $oldYear->id,
            'fee_type_id' => $feeType->id,
            'amount_due' => 150000,
            'amount_paid' => 50000,
            'status' => 'PARTIELLE',
        ]);

        // --- Données de l'année active (2026-2027) ---
        $activePeriod = Period::create([
            'academic_year_id' => $activeYear->id,
            'name' => '1er Semestre Actif',
            'type' => 'SEMESTRE',
            'order' => 1,
            'start_date' => '2026-10-01',
            'end_date' => '2027-02-15',
            'is_closed' => false,
        ]);
        $activeClass = SchoolClass::create([
            'academic_year_id' => $activeYear->id,
            'level_id' => $level->id,
            'name' => 'Classe Active 2026',
            'capacity' => 40,
        ]);
        $activeStudent = Student::create([
            'matricule' => 'MAT-ACT-2026',
            'first_name' => 'Nouveau',
            'last_name' => 'Laureat',
            'gender' => 'F',
            'birth_date' => '2013-05-20',
            'birth_place' => 'Niamey',
            'status' => 'ACTIF',
        ]);
        $activeEnrollment = Enrollment::create([
            'student_id' => $activeStudent->id,
            'class_id' => $activeClass->id,
            'academic_year_id' => $activeYear->id,
            'enrollment_number' => 'INS-2026-0001',
            'type' => 'NOUVEAU',
            'status' => 'VALIDE',
            'enrollment_date' => '2026-10-02',
        ]);
        $activeEval = Evaluation::create([
            'teacher_id' => $teacher->id,
            'period_id' => $activePeriod->id,
            'class_id' => $activeClass->id,
            'subject_id' => $subject->id,
            'title' => 'Devoir Actif 2026',
            'type' => 'DEVOIR',
            'max_score' => 20,
            'coefficient' => 2,
            'evaluation_date' => '2026-11-15',
        ]);
        Grade::create([
            'evaluation_id' => $activeEval->id,
            'student_id' => $activeStudent->id,
            'score' => 17.5,
            'is_absent' => false,
        ]);
        ReportCard::create([
            'student_id' => $activeStudent->id,
            'class_id' => $activeClass->id,
            'period_id' => $activePeriod->id,
            'general_average' => 17.5,
            'rank' => 1,
            'appreciation' => 'Actif 2026',
        ]);
        Invoice::create([
            'invoice_number' => 'FAC-ACT-2026',
            'student_id' => $activeStudent->id,
            'enrollment_id' => $activeEnrollment->id,
            'academic_year_id' => $activeYear->id,
            'fee_type_id' => $feeType->id,
            'amount_due' => 200000,
            'amount_paid' => 120000,
            'status' => 'PARTIELLE',
        ]);

        // 1. Vérification Web : même avec ?academic_year_id=oldYear, seule l'année active s'affiche
        $this->actingAs($admin)
            ->get("/classes?academic_year_id={$oldYear->id}")
            ->assertOk()
            ->assertSee('Classe Active 2026')
            ->assertDontSee('Classe Archive 2024');

        $this->actingAs($admin)
            ->get("/classes/{$oldClass->id}")
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/students?search=Diplome')
            ->assertOk()
            ->assertDontSee('MAT-OLD-2024');

        $this->actingAs($admin)
            ->get('/students?search=Laureat')
            ->assertOk()
            ->assertSee('MAT-ACT-2026');

        $this->actingAs($admin)
            ->get('/evaluations')
            ->assertOk()
            ->assertSee('Devoir Actif 2026')
            ->assertDontSee('Devoir Archive 2024');

        $this->actingAs($admin)
            ->get('/report-cards')
            ->assertOk()
            ->assertSee('Classe Active 2026')
            ->assertDontSee('Classe Archive 2024');

        $this->actingAs($admin)
            ->get('/invoices?search=FAC-')
            ->assertOk()
            ->assertSee('FAC-ACT-2026')
            ->assertDontSee('FAC-OLD-2024');

        // 2. Vérification API Mobile : uniquement les données de l'année active
        $token = ApiToken::create([
            'user_id' => $admin->id,
            'name' => 'Mobile Isolation Test',
            'token' => 'iso-mobile-token-999999',
            'expires_at' => now()->addDays(30),
        ]);

        $this->withToken($token->token)
            ->getJson('/api/v1/classes')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Classe Active 2026'])
            ->assertJsonMissing(['name' => 'Classe Archive 2024']);

        $this->withToken($token->token)
            ->getJson("/api/v1/classes/{$oldClass->id}/students")
            ->assertNotFound();

        $this->withToken($token->token)
            ->getJson('/api/v1/grades')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Devoir Actif 2026'])
            ->assertJsonMissing(['title' => 'Devoir Archive 2024']);

        $this->withToken($token->token)
            ->getJson("/api/v1/evaluations/{$oldEval->id}")
            ->assertNotFound();

        $this->withToken($token->token)
            ->getJson("/api/v1/report-cards?student_id={$activeStudent->id}")
            ->assertOk()
            ->assertJsonFragment(['class_name' => 'Classe Active 2026']);

        $this->withToken($token->token)
            ->getJson("/api/v1/report-cards?student_id={$oldStudent->id}")
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'children' => [],
                'report_cards' => [],
            ]);

        $this->withToken($token->token)
            ->getJson('/api/v1/finances')
            ->assertOk()
            ->assertJsonFragment(['invoice_number' => 'FAC-ACT-2026'])
            ->assertJsonMissing(['invoice_number' => 'FAC-OLD-2024']);

        $dashboardJson = $this->withToken($token->token)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Devoir Actif 2026'])
            ->assertJsonMissing(['title' => 'Devoir Archive 2024'])
            ->json();

        $this->assertEquals('2026-2027', $dashboardJson['academic_year']);
        $this->assertEquals(1, $dashboardJson['stats']['students_count']);
        $this->assertEquals(1, $dashboardJson['stats']['classes_count']);
        $this->assertEquals(60.0, (float) $dashboardJson['stats']['recovery_rate']);
        $this->assertEquals(120000, $dashboardJson['stats']['total_collected_fcfa']);
    }
}
