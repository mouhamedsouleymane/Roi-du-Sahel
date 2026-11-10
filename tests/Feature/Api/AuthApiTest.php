<?php

namespace Tests\Feature\Api;

use App\Models\Guardian;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson(route('api.v1.health'));

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('school', 'CSP Les Rois du Sahel');
    }

    public function test_user_can_login_via_api(): void
    {
        $user = User::factory()->create([
            'email' => 'testapi@roisdusahel.ne',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson(route('api.v1.login'), [
            'email' => 'testapi@roisdusahel.ne',
            'password' => 'Secret123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'token',
                'user' => ['id', 'name', 'email', 'role'],
            ]);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'wrongpass@roisdusahel.ne',
            'password' => Hash::make('CorrectPassword'),
        ]);

        $response = $this->postJson(route('api.v1.login'), [
            'email' => 'wrongpass@roisdusahel.ne',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_user_can_access_dashboard_api(): void
    {
        $user = User::factory()->create([
            'email' => 'dash@roisdusahel.ne',
            'password' => Hash::make('Secret123!'),
        ]);

        $loginResponse = $this->postJson(route('api.v1.login'), [
            'email' => 'dash@roisdusahel.ne',
            'password' => 'Secret123!',
        ]);

        $token = $loginResponse->json('token');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson(route('api.v1.dashboard'));

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_authenticated_user_can_access_classes_and_finances_api(): void
    {
        $user = User::factory()->create([
            'email' => 'modules@roisdusahel.ne',
            'password' => Hash::make('Secret123!'),
        ]);

        $loginResponse = $this->postJson(route('api.v1.login'), [
            'email' => 'modules@roisdusahel.ne',
            'password' => 'Secret123!',
        ]);

        $token = $loginResponse->json('token');

        $classesResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson(route('api.v1.classes'));
        $classesResponse->assertOk()->assertJsonPath('success', true);

        $financesResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson(route('api.v1.finances'));
        $financesResponse->assertOk()->assertJsonPath('success', true);
    }

    public function test_parent_without_children_cannot_login(): void
    {
        Role::firstOrCreate(['name' => 'Parent'], ['guard_name' => 'web']);

        $user = User::factory()->create([
            'email' => 'childless.parent@roisdusahel.ne',
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole('Parent');

        // Create guardian profile with 0 students
        Guardian::create([
            'user_id' => $user->id,
            'first_name' => 'Papa',
            'last_name' => 'SansEnfant',
            'phone_primary' => '90001122',
        ]);

        $response = $this->postJson(route('api.v1.login'), [
            'email' => 'childless.parent@roisdusahel.ne',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_parent_with_children_can_login(): void
    {
        Role::firstOrCreate(['name' => 'Parent'], ['guard_name' => 'web']);

        $user = User::factory()->create([
            'email' => 'active.parent@roisdusahel.ne',
            'password' => Hash::make('Password123!'),
        ]);
        $user->assignRole('Parent');

        $guardian = Guardian::create([
            'user_id' => $user->id,
            'first_name' => 'Maman',
            'last_name' => 'AvecEnfant',
            'phone_primary' => '91112233',
        ]);

        $student = Student::create([
            'matricule' => 'RS-TEST-0001',
            'first_name' => 'Enfant',
            'last_name' => 'Inscrit',
            'gender' => 'M',
            'birth_date' => '2015-05-10',
            'birth_place' => 'Niamey',
            'status' => 'ACTIF',
        ]);

        $guardian->students()->attach($student->id, ['is_primary_contact' => true]);

        $response = $this->postJson(route('api.v1.login'), [
            'email' => 'active.parent@roisdusahel.ne',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.role', 'parent');
    }
}
