<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Cycle;
use App\Models\Evaluation;
use App\Models\Level;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_cannot_be_closed_before_its_end_date(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->addMonths(2)->toDateString());

        $response = $this->actingAs($user)->patch($this->toggleClosePath($period));

        $response->assertSessionHas('error');
        $this->assertFalse($period->fresh()->is_closed);
    }

    public function test_period_cannot_be_closed_on_its_end_date(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->toDateString());

        $response = $this->actingAs($user)->patch($this->toggleClosePath($period));

        $response->assertSessionHas('error');
        $this->assertFalse($period->fresh()->is_closed);
    }

    public function test_period_can_be_closed_after_its_end_date(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->subDay()->toDateString());

        $response = $this->actingAs($user)->patch($this->toggleClosePath($period));

        $response->assertRedirect("/academic-years/{$period->academic_year_id}");
        $this->assertTrue($period->fresh()->is_closed);
    }

    public function test_closed_period_can_be_reopened_before_its_end_date(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->addMonths(2)->toDateString(), isClosed: true);

        $response = $this->actingAs($user)->patch($this->toggleClosePath($period));

        $response->assertRedirect("/academic-years/{$period->academic_year_id}");
        $response->assertSessionMissing('error');
        $this->assertFalse($period->fresh()->is_closed);
    }

    public function test_close_button_is_disabled_while_the_period_is_still_in_progress(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->addMonths(2)->toDateString());

        $response = $this->actingAs($user)->get("/academic-years/{$period->academic_year_id}");

        $response->assertOk();
        $response->assertSee('Impossible de clôturer', false);
        $response->assertDontSee('toggle-close', false);
    }

    public function test_close_button_is_available_once_the_period_has_ended(): void
    {
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->subDay()->toDateString());

        $response = $this->actingAs($user)->get("/academic-years/{$period->academic_year_id}");

        $response->assertOk();
        $response->assertSee('toggle-close', false);
        $response->assertDontSee('Impossible de clôturer', false);
    }

    public function test_creating_academic_year_auto_generates_five_periods(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/academic-years', [
            'name' => '2028-2029',
            'start_date' => '2028-10-01',
            'end_date' => '2029-06-30',
            'is_active' => '0',
        ]);

        $response->assertRedirect();
        $year = AcademicYear::where('name', '2028-2029')->firstOrFail();
        $this->assertSame(3, $year->periods()->where('type', 'TRIMESTRE')->count());
        $this->assertSame(2, $year->periods()->where('type', 'SEMESTRE')->count());
    }

    public function test_upcoming_and_current_period_badges_reflect_real_dates(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => today()->subMonth()->toDateString(),
            'end_date' => today()->addMonths(8)->toDateString(),
        ]);

        Period::create([
            'academic_year_id' => $year->id,
            'name' => '1er Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 1,
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->addDays(20)->toDateString(),
            'is_closed' => false,
        ]);

        Period::create([
            'academic_year_id' => $year->id,
            'name' => '2ème Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 2,
            'start_date' => today()->addDays(21)->toDateString(),
            'end_date' => today()->addDays(90)->toDateString(),
            'is_closed' => false,
        ]);

        $response = $this->actingAs($user)->get("/academic-years/{$year->id}");
        $response->assertOk();
        $response->assertSee('✅ En cours');
        $response->assertSee('⏳ À venir');
    }

    public function test_period_with_evaluations_cannot_be_deleted(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->addMonths(2)->toDateString());

        $cycle = Cycle::create(['code' => 'PRIMAIRE', 'name' => 'Primaire']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => 'CI', 'name' => 'CI']);
        $schoolClass = SchoolClass::create([
            'academic_year_id' => $period->academic_year_id,
            'level_id' => $level->id,
            'name' => 'CI A',
        ]);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-900', 'speciality' => 'Primaire']);

        Evaluation::create([
            'period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'title' => 'Devoir 1',
            'type' => 'DEVOIR',
            'max_score' => 10,
            'coefficient' => 1,
            'evaluation_date' => today()->toDateString(),
        ]);

        $response = $this->actingAs($user)->delete("/academic-years/{$period->academic_year_id}/periods/{$period->id}");
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('periods', ['id' => $period->id]);
    }

    public function test_overlapping_period_dates_are_rejected(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $period1 = $this->makePeriod(today()->addDays(30)->toDateString());

        $response = $this->actingAs($user)->post("/academic-years/{$period1->academic_year_id}/periods", [
            'name' => '2ème Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 2,
            'start_date' => today()->addDays(15)->toDateString(),
            'end_date' => today()->addDays(60)->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(1, Period::where('academic_year_id', $period1->academic_year_id)->count());
    }

    public function test_closed_period_blocks_new_evaluation_creation(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $period = $this->makePeriod(today()->subDay()->toDateString(), isClosed: true);

        $cycle = Cycle::create(['code' => 'PRIMAIRE', 'name' => 'Primaire']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => 'CI', 'name' => 'CI']);
        $schoolClass = SchoolClass::create([
            'academic_year_id' => $period->academic_year_id,
            'level_id' => $level->id,
            'name' => 'CI A',
        ]);
        $subject = Subject::create(['code' => 'MATH', 'name' => 'Mathématiques']);
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'matricule' => 'ENS-901', 'speciality' => 'Primaire']);

        $response = $this->actingAs($user)->post('/evaluations', [
            'period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'title' => 'Devoir bloqué',
            'type' => 'DEVOIR',
            'max_score' => 10,
            'evaluation_date' => today()->subDays(5)->toDateString(),
        ]);

        $response->assertSessionHasErrors('period_id');
        $this->assertDatabaseMissing('evaluations', ['title' => 'Devoir bloqué']);
    }

    public function test_chronological_order_between_periods_is_enforced(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
        ]);

        Period::create([
            'academic_year_id' => $year->id,
            'name' => '1er Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 1,
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
        ]);

        // Tentative de placer le 2ème Trimestre AVANT le 1er Trimestre (sans chevauchement)
        $response = $this->actingAs($user)->post("/academic-years/{$year->id}/periods", [
            'name' => '2ème Trimestre',
            'type' => 'TRIMESTRE',
            'order' => 2,
            'start_date' => '2026-10-05',
            'end_date' => '2026-11-20',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(1, $year->periods()->count());
    }

    public function test_closing_academic_year_closes_all_its_periods_and_locks_edits_and_deletes(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2023-2024',
            'start_date' => '2023-10-01',
            'end_date' => '2024-06-30',
            'is_active' => false,
            'is_closed' => false,
        ]);
        $year->generatePeriods();

        $this->actingAs($user)->patch("/academic-years/{$year->id}/toggle-close")->assertRedirect('/academic-years');

        $this->assertTrue($year->fresh()->is_closed);
        $this->assertSame(0, $year->periods()->where('is_closed', false)->count());

        // Modification et suppression d'une année clôturée interdites
        $this->actingAs($user)->put("/academic-years/{$year->id}", [
            'name' => '2023-2024 Modifiée',
            'start_date' => '2023-10-01',
            'end_date' => '2024-06-30',
        ])->assertSessionHas('error');

        $this->actingAs($user)->delete("/academic-years/{$year->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    public function test_academic_year_dates_cannot_shrink_past_existing_periods(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
        ]);
        $year->generatePeriods();

        $response = $this->actingAs($user)->put("/academic-years/{$year->id}", [
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-05-01',
        ]);

        $response->assertSessionHasErrors('end_date');
    }

    private function makePeriod(string $endDate, bool $isClosed = false): Period
    {
        $year = AcademicYear::create([
            'name' => '2025-2026',
            'start_date' => today()->subMonths(9)->toDateString(),
            'end_date' => today()->addMonths(6)->toDateString(),
        ]);

        return Period::create([
            'academic_year_id' => $year->id,
            'name' => 'Trimestre 1',
            'type' => 'TRIMESTRE',
            'order' => 1,
            'start_date' => today()->subMonths(3)->toDateString(),
            'end_date' => $endDate,
            'is_closed' => $isClosed,
        ]);
    }

    private function toggleClosePath(Period $period): string
    {
        return "/academic-years/{$period->academic_year_id}/periods/{$period->id}/toggle-close";
    }
}
