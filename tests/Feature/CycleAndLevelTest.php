<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubjectCoefficient;
use App\Models\Cycle;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CycleAndLevelTest extends TestCase
{
    use RefreshDatabase;

    // ==================== TESTS CYCLES ====================

    public function test_cycles_index_page_can_be_rendered(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create([
            'code' => 'COLLEGE',
            'name' => 'Collège',
            'uniform_tshirt_color' => 'Jaune',
        ]);
        Level::create([
            'cycle_id' => $cycle->id,
            'code' => '6EME',
            'name' => 'Sixième',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->get('/cycles');

        $response->assertStatus(200);
        $response->assertSee('Collège');
        $response->assertSee('Sixième');
    }

    public function test_cycle_can_be_created(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/cycles', [
            'code' => 'LYCEE',
            'name' => 'Lycée',
            'uniform_tshirt_color' => 'Jaune',
            'start_time' => '08:00',
            'end_time' => '13:30',
        ]);

        $response->assertRedirect(route('cycles.index'));
        $this->assertDatabaseHas('cycles', [
            'code' => 'LYCEE',
            'name' => 'Lycée',
        ]);
    }

    public function test_cycle_show_page_displays_levels_and_classes(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create([
            'code' => 'PRIMAIRE',
            'name' => 'Primaire',
            'uniform_tshirt_color' => 'Violet',
        ]);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'CM2',
            'name' => 'Cours Moyen 2',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->get("/cycles/{$cycle->id}");

        $response->assertStatus(200);
        $response->assertSee('Primaire');
        $response->assertSee('Cours Moyen 2');
    }

    public function test_cycle_can_be_updated(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create([
            'code' => 'MATERNELLE',
            'name' => 'Maternelle',
            'uniform_tshirt_color' => 'Violet',
        ]);

        $response = $this->actingAs($user)->put("/cycles/{$cycle->id}", [
            'code' => 'MATERNELLE',
            'name' => 'Maternelle Update',
            'uniform_tshirt_color' => 'Vert',
            'start_time' => '08:30',
            'end_time' => '12:00',
        ]);

        $response->assertRedirect(route('cycles.index'));
        $this->assertDatabaseHas('cycles', [
            'id' => $cycle->id,
            'name' => 'Maternelle Update',
            'uniform_tshirt_color' => 'Vert',
        ]);
    }

    public function test_cycle_can_be_toggled_active(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create([
            'code' => 'TEST',
            'name' => 'Test Cycle',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->patch("/cycles/{$cycle->id}/toggle-active");

        $response->assertRedirect(route('cycles.index'));
        $this->assertFalse($cycle->refresh()->is_active);

        $this->actingAs($user)->patch("/cycles/{$cycle->id}/toggle-active");
        $this->assertTrue($cycle->refresh()->is_active);
    }

    public function test_cycle_cannot_be_deleted_if_it_has_levels(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'TEST_LEVEL',
            'name' => 'Test Level',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->delete("/cycles/{$cycle->id}");

        $response->assertRedirect(route('cycles.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('cycles', ['id' => $cycle->id]);
    }

    public function test_cycle_can_be_deleted_if_empty(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);

        $response = $this->actingAs($user)->delete("/cycles/{$cycle->id}");

        $response->assertRedirect(route('cycles.index'));
        $this->assertDatabaseMissing('cycles', ['id' => $cycle->id]);
    }

    public function test_cycle_code_must_be_unique(): void
    {
        $user = User::factory()->create();
        Cycle::create(['code' => 'UNIQUE', 'name' => 'First']);

        $response = $this->actingAs($user)->post('/cycles', [
            'code' => 'UNIQUE',
            'name' => 'Second',
        ]);

        $response->assertSessionHasErrors('code');
    }

    // ==================== TESTS NIVEAUX ====================

    public function test_level_can_be_added_to_cycle(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);

        $response = $this->actingAs($user)->post("/cycles/{$cycle->id}/levels", [
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        $response->assertRedirect(route('cycles.show', $cycle));
        $this->assertDatabaseHas('levels', [
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
        ]);
    }

    public function test_level_code_must_be_unique_within_cycle(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->post("/cycles/{$cycle->id}/levels", [
            'code' => 'L1',
            'name' => 'Another Level 1',
            'order_index' => 2,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_level_can_be_deleted_if_no_classes(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->delete("/cycles/{$cycle->id}/levels/{$level->id}");

        $response->assertRedirect(route('cycles.show', $cycle));
        $this->assertDatabaseMissing('levels', ['id' => $level->id]);
    }

    public function test_level_cannot_be_deleted_if_has_classes(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        // Create an academic year first (required for classes)
        DB::table('academic_years')->insert([
            'id' => 1,
            'name' => '2024-2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Use raw insert to bypass FK constraints in SQLite test
        DB::table('classes')->insert([
            'name' => 'Classe Test',
            'level_id' => $level->id,
            'academic_year_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete("/cycles/{$cycle->id}/levels/{$level->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('levels', ['id' => $level->id]);
    }

    public function test_cycle_delete_button_is_disabled_when_the_cycle_has_levels(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->get('/cycles');

        $response->assertOk();
        $response->assertSee('Impossible de supprimer : ce cycle contient 1 niveau(x)', false);
        $response->assertDontSee('value="DELETE"', false);
    }

    public function test_cycle_delete_button_is_available_when_the_cycle_is_empty(): void
    {
        $user = User::factory()->create();
        Cycle::create(['code' => 'TEST', 'name' => 'Test']);

        $response = $this->actingAs($user)->get('/cycles');

        $response->assertOk();
        $response->assertSee('value="DELETE"', false);
        $response->assertDontSee('Impossible de supprimer', false);
    }

    public function test_level_delete_button_is_disabled_when_the_level_has_classes(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        // Use raw insert to bypass FK constraints in SQLite test
        DB::table('academic_years')->insert([
            'id' => 1,
            'name' => '2024-2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('classes')->insert([
            'name' => 'Classe Test',
            'level_id' => $level->id,
            'academic_year_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get("/cycles/{$cycle->id}");

        $response->assertOk();
        $response->assertSee('Impossible de supprimer : ce niveau contient 1 classe(s)', false);
        $response->assertDontSee('value="DELETE"', false);
    }

    public function test_level_delete_button_is_available_when_the_level_has_no_classes(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);

        $response = $this->actingAs($user)->get("/cycles/{$cycle->id}");

        $response->assertOk();
        $response->assertSee('value="DELETE"', false);
        $response->assertDontSee('Impossible de supprimer', false);
    }

    public function test_level_cannot_be_deleted_if_it_has_coefficients(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);
        $subject = Subject::create([
            'code' => 'MATH',
            'name' => 'Mathématiques',
            'category' => 'scientifique',
        ]);
        ClassSubjectCoefficient::create([
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'coefficient' => 2,
            'weekly_hours' => 4,
        ]);

        $response = $this->actingAs($user)->delete("/cycles/{$cycle->id}/levels/{$level->id}");

        $response->assertRedirect(route('cycles.show', $cycle));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('levels', ['id' => $level->id]);
    }

    public function test_level_delete_button_is_disabled_when_the_level_has_coefficients(): void
    {
        $user = User::factory()->create();
        $cycle = Cycle::create(['code' => 'TEST', 'name' => 'Test']);
        $level = Level::create([
            'cycle_id' => $cycle->id,
            'code' => 'L1',
            'name' => 'Level 1',
            'order_index' => 1,
        ]);
        $subject = Subject::create([
            'code' => 'MATH',
            'name' => 'Mathématiques',
            'category' => 'scientifique',
        ]);
        ClassSubjectCoefficient::create([
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'coefficient' => 2,
            'weekly_hours' => 4,
        ]);

        $response = $this->actingAs($user)->get("/cycles/{$cycle->id}");

        $response->assertOk();
        $response->assertSee('Impossible de supprimer : 1 coefficient(s) y sont associés', false);
        $response->assertDontSee('value="DELETE"', false);
    }

    public function test_guest_cannot_access_cycles(): void
    {
        $response = $this->get('/cycles');
        $response->assertRedirect('/login');
    }

    public function test_cycles_and_levels_strictly_display_only_active_year_classes(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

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

        SchoolClass::create(['academic_year_id' => $oldYear->id, 'level_id' => $level->id, 'name' => '6ème Archive 2024', 'capacity' => 40]);
        SchoolClass::create(['academic_year_id' => $activeYear->id, 'level_id' => $level->id, 'name' => '6ème Active 2026', 'capacity' => 40]);

        $this->actingAs($user)->get('/cycles')
            ->assertOk()
            ->assertSee('1 classe(s)')
            ->assertSee('2026-2027');

        $this->actingAs($user)->get("/cycles/{$cycle->id}")
            ->assertOk()
            ->assertSee('6ème Active 2026')
            ->assertDontSee('6ème Archive 2024');

        $this->actingAs($user)->get("/cycles/{$cycle->id}/levels/{$level->id}")
            ->assertOk()
            ->assertSee('6ème Active 2026')
            ->assertDontSee('6ème Archive 2024')
            ->assertSee("level_id={$level->id}", false);
    }

    public function test_cycles_index_displays_cycles_in_pedagogical_order(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège']);
        Cycle::create(['code' => 'PRIMAIRE', 'name' => 'Primaire']);
        Cycle::create(['code' => 'MATERNELLE', 'name' => 'Maternelle']);

        $this->actingAs($user)->get('/cycles')
            ->assertOk()
            ->assertSeeInOrder(['Maternelle', 'Primaire', 'Collège', 'Lycée']);
    }

    public function test_level_routes_enforce_cycle_scope_bindings(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        $cycleA = Cycle::create(['code' => 'MATERNELLE', 'name' => 'Maternelle']);
        $cycleB = Cycle::create(['code' => 'LYCEE', 'name' => 'Lycée']);
        $levelB = Level::create(['cycle_id' => $cycleB->id, 'code' => 'TLE', 'name' => 'Terminale', 'order_index' => 1]);

        $this->actingAs($user)->get("/cycles/{$cycleA->id}/levels/{$levelB->id}")->assertNotFound();

        $this->actingAs($user)->put("/cycles/{$cycleA->id}/levels/{$levelB->id}", [
            'code' => 'TLE',
            'name' => 'Hack',
            'order_index' => 1,
        ])->assertNotFound();

        $this->actingAs($user)->delete("/cycles/{$cycleA->id}/levels/{$levelB->id}")->assertNotFound();

        $this->assertDatabaseHas('levels', ['id' => $levelB->id, 'name' => 'Terminale']);
    }

    public function test_cycle_validates_schedule_times_color_and_normalizes_code(): void
    {
        /** @var User $user */
        $user = User::factory()->create();

        // Heure de fin avant heure de début et couleur invalide
        $this->actingAs($user)->post('/cycles', [
            'code' => 'lycee',
            'name' => 'Lycée',
            'start_time' => '14:00',
            'end_time' => '08:00',
            'uniform_tshirt_color' => 'Rose',
        ])->assertSessionHasErrors(['end_time', 'uniform_tshirt_color']);

        // Code en minuscule normalisé en majuscule
        $this->actingAs($user)->post('/cycles', [
            'code' => ' lycee ',
            'name' => 'Lycée',
            'start_time' => '08:00',
            'end_time' => '13:30',
            'uniform_tshirt_color' => 'Jaune',
        ])->assertRedirect(route('cycles.index'));

        $this->assertDatabaseHas('cycles', ['code' => 'LYCEE', 'uniform_tshirt_color' => 'Jaune']);
    }

    public function test_cycle_cannot_be_deactivated_if_it_has_active_year_classes(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $activeYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'COLLEGE', 'name' => 'Collège', 'is_active' => true]);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => '6EME', 'name' => 'Sixième', 'order_index' => 1]);
        SchoolClass::create(['academic_year_id' => $activeYear->id, 'level_id' => $level->id, 'name' => '6ème A', 'capacity' => 40]);

        $this->actingAs($user)->patch("/cycles/{$cycle->id}/toggle-active")
            ->assertRedirect(route('cycles.index'))
            ->assertSessionHas('error');

        $this->assertTrue($cycle->fresh()->is_active);
    }

    public function test_level_can_be_updated_and_cannot_be_deleted_if_linked_to_fee_structures_or_teachers(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-10-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $cycle = Cycle::create(['code' => 'PRIMAIRE', 'name' => 'Primaire']);
        $level = Level::create(['cycle_id' => $cycle->id, 'code' => 'CI', 'name' => 'Cours Initiation', 'order_index' => 1]);

        // Mise à jour du niveau sans order_index avec normalisation du code
        $this->actingAs($user)->put("/cycles/{$cycle->id}/levels/{$level->id}", [
            'code' => ' ci ',
            'name' => 'Cours d\'Initiation',
        ])->assertRedirect(route('cycles.show', $cycle));

        $this->assertDatabaseHas('levels', ['id' => $level->id, 'code' => 'CI', 'name' => 'Cours d\'Initiation', 'order_index' => 1]);

        // Ajout d'un nouveau niveau sans order_index -> calcul automatique en coulisses
        $this->actingAs($user)->post("/cycles/{$cycle->id}/levels", [
            'code' => 'cp',
            'name' => 'Cours Préparatoire',
        ])->assertRedirect(route('cycles.show', $cycle));

        $this->assertDatabaseHas('levels', ['cycle_id' => $cycle->id, 'code' => 'CP', 'order_index' => 2]);

        // Le champ order_index n'est plus exposé dans les vues
        $this->actingAs($user)->get("/cycles/{$cycle->id}")
            ->assertOk()
            ->assertDontSee('name="order_index"', false);

        // Blocage si rattaché à une grille tarifaire
        $feeType = FeeType::create(['code' => 'SCOLARITE', 'name' => 'Scolarité', 'is_active' => true]);
        $feeStructure = FeeStructure::create([
            'fee_type_id' => $feeType->id,
            'academic_year_id' => $year->id,
            'cycle_id' => $cycle->id,
            'level_id' => $level->id,
            'amount' => 50000,
        ]);

        $this->actingAs($user)->delete("/cycles/{$cycle->id}/levels/{$level->id}")
            ->assertRedirect(route('cycles.show', $cycle))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('levels', ['id' => $level->id]);

        $feeStructure->delete();

        // Blocage si rattaché à un enseignant
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create();
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'matricule' => 'ENS-LVL-01',
            'speciality' => 'Primaire',
            'status' => 'ACTIF',
        ]);
        $level->teachers()->attach($teacher->id);

        $this->actingAs($user)->delete("/cycles/{$cycle->id}/levels/{$level->id}")
            ->assertRedirect(route('cycles.show', $cycle))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('levels', ['id' => $level->id]);
    }
}
