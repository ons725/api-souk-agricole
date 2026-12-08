<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return $user->createToken('api')->plainTextToken;
    }

    public function test_register_returns_a_bearer_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Ons Maraghni',
            'email' => 'ons@example.com',
            'password' => 'Souk2026!',
            'password_confirmation' => 'Souk2026!',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email']])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'ons@example.com');

        $this->assertDatabaseHas('users', ['email' => 'ons@example.com']);
    }

    public function test_register_validation_errors(): void
    {
        User::factory()->create(['email' => 'deja@example.com']);

        $this->postJson('/api/register', [
            'name' => '',
            'email' => 'deja@example.com',
            'password' => 'court',
            'password_confirmation' => 'autre',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_returns_a_bearer_token(): void
    {
        User::factory()->create(['email' => 'vendeur@example.com']);

        $this->postJson('/api/login', [
            'email' => 'vendeur@example.com',
            'password' => 'password',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'user'])
            ->assertJsonPath('user.email', 'vendeur@example.com');
    }

    public function test_login_with_wrong_password_returns_422(): void
    {
        User::factory()->create(['email' => 'vendeur@example.com']);

        $this->postJson('/api/login', [
            'email' => 'vendeur@example.com',
            'password' => 'mauvais-mot-de-passe',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_user_endpoint_requires_a_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_returns_connected_user(): void
    {
        $user = User::factory()->create(['email' => 'moi@example.com']);

        $this->withHeader('Authorization', 'Bearer '.$this->tokenFor($user))
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'moi@example.com');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertNoContent();

        // Le jeton courant est supprimé de la base : il ne peut plus ouvrir de route protégée.
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
