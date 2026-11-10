<?php

namespace Tests\Feature\Api;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_password_via_api(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
        ]);

        $token = ApiToken::createForUser($user, 'mobile_flutter', 90);

        $response = $this->withHeader('Authorization', 'Bearer '.$token->token)
            ->putJson('/api/v1/password', [
                'current_password' => 'old-password-123',
                'password' => 'new-secure-password-456',
                'password_confirmation' => 'new-secure-password-456',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Votre mot de passe a été modifié avec succès.',
            ]);

        $this->assertTrue(Hash::check('new-secure-password-456', $user->fresh()->password));
    }

    public function test_user_cannot_update_password_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('correct-password'),
        ]);

        $token = ApiToken::createForUser($user, 'mobile_flutter', 90);

        $response = $this->withHeader('Authorization', 'Bearer '.$token->token)
            ->putJson('/api/v1/password', [
                'current_password' => 'wrong-current-password',
                'password' => 'new-password-789',
                'password_confirmation' => 'new-password-789',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Le mot de passe actuel est incorrect.',
            ]);
    }
}
