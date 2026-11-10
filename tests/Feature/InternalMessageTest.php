<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Role;
use App\Models\SchoolMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternalMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_admin_can_access_messages_page_and_see_sidebar_link(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin->roles()->sync([$adminRole->id]);

        $response = $this->actingAs($admin)->get(route('messages.index'));

        $response->assertOk();
        $response->assertSee(route('messages.index'));
        $response->assertSee('Messagerie');
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get(route('messages.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_parent_cannot_see_messages_destined_for_other_parents(): void
    {
        $parentUserA = User::factory()->create(['name' => 'Parent A']);
        $guardianA = Guardian::create([
            'user_id' => $parentUserA->id,
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone_primary' => '90000001',
        ]);

        $parentUserB = User::factory()->create(['name' => 'Parent B']);
        $guardianB = Guardian::create([
            'user_id' => $parentUserB->id,
            'first_name' => 'Fatima',
            'last_name' => 'Ali',
            'phone_primary' => '90000002',
        ]);

        // Message privé pour Parent B uniquement
        SchoolMessage::create([
            'sender_id' => null,
            'recipient_id' => $parentUserB->id,
            'guardian_id' => $guardianB->id,
            'subject' => 'Secret pour Parent B',
            'body' => 'Informations confidentielles de l\'élève B.',
            'category' => 'CONVOCATION',
            'is_from_school' => true,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
        ]);

        // Parent A se connecte : il ne doit pas voir le message du Parent B
        $response = $this->actingAs($parentUserA)->get(route('messages.index'));
        $response->assertOk();
        $response->assertDontSee('Secret pour Parent B');
        $response->assertDontSee('Informations confidentielles de l\'élève B.');
    }

    public function test_user_can_mark_message_as_read(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin->roles()->sync([$adminRole->id]);

        $message = SchoolMessage::create([
            'sender_id' => null,
            'recipient_id' => $admin->id,
            'subject' => 'Nouveau message à lire',
            'body' => 'Contenu du test.',
            'category' => 'MESSAGE',
            'is_from_school' => false,
            'is_automated' => false,
            'is_broadcast' => false,
            'is_read' => false,
        ]);

        $response = $this->actingAs($admin)->patch(route('messages.read', $message->id));
        $response->assertRedirect();

        $this->assertTrue($message->fresh()->is_read);
    }
}
