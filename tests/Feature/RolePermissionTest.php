<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_permissions_can_be_assigned_to_user(): void
    {
        $user = User::factory()->create();

        $role = Role::create([
            'name' => 'Directeur',
            'display_name' => 'Directeur Général',
        ]);

        $permission = Permission::create([
            'name' => 'manage-settings',
            'display_name' => 'Gérer les Paramètres',
        ]);

        $role->givePermissionTo($permission);
        $user->assignRole($role);

        $this->assertTrue($user->hasRole('Directeur'));
        $this->assertTrue($user->hasPermissionTo('manage-settings'));
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $this->assertTrue($user->hasPermissionTo('any-random-permission'));
        $this->assertTrue($user->can('any-random-permission'));
    }

    public function test_seeder_populates_four_crud_permissions_for_each_module(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $catalog = Permission::modulesCatalog();
        $actions = ['view', 'create', 'edit', 'delete'];

        foreach ($catalog as $groupData) {
            foreach ($groupData['modules'] as $moduleSlug => $moduleData) {
                foreach ($actions as $action) {
                    $expectedName = "{$action}-{$moduleSlug}";
                    $this->assertDatabaseHas('permissions', [
                        'name' => $expectedName,
                    ]);
                }
            }
        }
    }

    public function test_laravel_gate_integration_with_permissions(): void
    {
        $user = User::factory()->create();
        $perm = Permission::create([
            'name' => 'create-students',
            'display_name' => 'Ajouter un élève',
            'group' => 'scolarite',
        ]);

        $role = Role::create([
            'name' => 'Secrétaire',
            'display_name' => 'Secrétaire',
        ]);
        $role->givePermissionTo($perm);
        $user->assignRole($role);

        $this->assertTrue($user->can('create-students'));
        $this->assertFalse($user->can('delete-students'));
    }

    public function test_parent_is_redirected_from_dashboard_to_parent_portal(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $parentUser = User::factory()->create();
        $parentUser->assignRole('Parent');

        $response = $this->actingAs($parentUser)->get('/dashboard');

        $response->assertRedirect(route('portal.parent'));
    }

    public function test_parent_cannot_access_roles_or_users_management(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $parentUser = User::factory()->create();
        $parentUser->assignRole('Parent');

        $this->actingAs($parentUser)->get('/roles')->assertStatus(403);
        $this->actingAs($parentUser)->get('/users')->assertStatus(403);
        $this->actingAs($parentUser)->get('/settings')->assertStatus(403);
    }

    public function test_parent_sidebar_only_shows_parent_portal_and_no_admin_modules(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $parentUser = User::factory()->create();
        $parentUser->assignRole('Parent');

        $response = $this->actingAs($parentUser)->get(route('portal.parent'));

        $response->assertStatus(200);
        $response->assertSee('Mon Espace Parent');
        $response->assertDontSee('Rôles &amp; Habilitations', false);
        $response->assertDontSee('Comptes Utilisateurs');
        $response->assertDontSee('Paramètres Établissement');
    }
}
