<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\ApiToken;
use App\Models\Attendance;
use App\Models\Cycle;
use App\Models\Guardian;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\SchoolMessage;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_finances(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@roisdusahel.ne',
        ]);

        $token = ApiToken::createForUser($user, 'Test Device');

        $response = $this->withHeader('Authorization', 'Bearer '.$token->token)
            ->getJson(route('api.v1.finances'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'summary' => [
                    'total_due',
                    'total_paid',
                    'total_remaining',
                    'recovery_rate',
                ],
                'invoices',
                'payments',
            ]);
    }

    public function test_unauthenticated_user_cannot_access_finances(): void
    {
        $response = $this->getJson(route('api.v1.finances'));

        $response->assertUnauthorized();
    }

    public function test_parent_can_send_and_list_internal_messages(): void
    {
        $user = User::factory()->create([
            'name' => 'Rahila Issoufou',
            'email' => 'rahila@roisdusahel.ne',
            'phone' => '90112233',
        ]);

        $guardian = Guardian::create([
            'user_id' => $user->id,
            'first_name' => 'Rahila',
            'last_name' => 'Issoufou',
            'relationship' => 'MERE',
            'phone_primary' => '90112233',
            'email' => 'rahila@roisdusahel.ne',
        ]);

        $token = ApiToken::createForUser($user, 'Parent Phone');

        $sendResponse = $this->withHeader('Authorization', 'Bearer '.$token->token)
            ->postJson(route('api.v1.messages.store'), [
                'subject' => 'Demande de rendez-vous',
                'body' => 'Bonjour, puis-je rencontrer le directeur demain ?',
                'category' => 'MESSAGE',
            ]);

        $sendResponse->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('school_messages', [
            'guardian_id' => $guardian->id,
            'is_from_school' => false,
            'subject' => 'Demande de rendez-vous',
        ]);

        $listResponse = $this->withHeader('Authorization', 'Bearer '.$token->token)
            ->getJson(route('api.v1.messages.index'));

        $listResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'messages');
    }

    public function test_recording_absence_automatically_creates_internal_alert_for_guardian(): void
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => '2025-10-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create([
            'name' => 'Collège',
            'code' => 'COLLEGE',
        ]);

        $level = Level::create([
            'cycle_id' => $cycle->id,
            'name' => '4ème',
            'code' => '4EME',
            'order' => 3,
        ]);

        $schoolClass = SchoolClass::create([
            'level_id' => $level->id,
            'academic_year_id' => $year->id,
            'name' => '4ème A',
            'capacity' => 40,
        ]);

        $student = Student::create([
            'matricule' => 'RDS-2026-001',
            'first_name' => 'Zeinabou',
            'last_name' => 'Issoufou',
            'gender' => 'F',
            'birth_date' => '2012-05-10',
            'birth_place' => 'Niamey',
            'status' => 'ACTIF',
        ]);

        $guardian = Guardian::create([
            'first_name' => 'Rahila',
            'last_name' => 'Issoufou',
            'relationship' => 'MERE',
            'phone_primary' => '90998877',
        ]);

        $student->guardians()->attach($guardian->id);

        Attendance::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'ABSENT',
        ]);

        $this->assertSame(1, SchoolMessage::where('guardian_id', $guardian->id)
            ->where('student_id', $student->id)
            ->where('category', 'ABSENCE')
            ->where('is_automated', true)
            ->count());
    }
}
