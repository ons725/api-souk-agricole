<?php

namespace Tests\Feature;

use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('api')->plainTextToken;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nom' => 'Huile d\'olive',
            'description' => 'Huile extra vierge.',
            'prix' => 25.50,
            'unite' => 'L',
            'region_id' => Region::factory()->create()->id,
        ], $overrides);
    }

    public function test_produits_index_is_public_and_paginated(): void
    {
        Produit::factory(3)->create(['user_id' => $this->user->id]);

        $this->getJson('/api/produits')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_produits_filter_by_region_search_and_per_page(): void
    {
        $sfax = Region::factory()->create(['slug' => 'sfax']);
        $tunis = Region::factory()->create(['slug' => 'tunis']);
        Produit::factory()->create(['user_id' => $this->user->id, 'region_id' => $sfax->id, 'nom' => 'Huile de Sfax']);
        Produit::factory()->create(['user_id' => $this->user->id, 'region_id' => $tunis->id, 'nom' => 'Huile de Tunis']);
        Produit::factory()->create(['user_id' => $this->user->id, 'region_id' => $sfax->id, 'nom' => 'Dattes']);

        $this->getJson('/api/produits?region=sfax')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/produits?search=Dattes')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/produits?per_page=2')->assertOk()->assertJsonPath('meta.per_page', 2);
    }

    public function test_produits_index_validation(): void
    {
        $this->getJson('/api/produits?region=introuvable')->assertUnprocessable();
        $this->getJson('/api/produits?per_page=0')->assertUnprocessable();
        $this->getJson('/api/produits?per_page=51')->assertUnprocessable();
    }

    public function test_produit_show_and_404(): void
    {
        $produit = Produit::factory()->create(['user_id' => $this->user->id, 'nom' => 'Miel']);

        $this->getJson('/api/produits/'.$produit->id)
            ->assertOk()
            ->assertJsonPath('data.nom', 'Miel');

        $this->getJson('/api/produits/9999')->assertNotFound();
    }

    public function test_create_produit_requires_a_token(): void
    {
        $this->postJson('/api/produits', $this->payload())->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_produit_as_owner(): void
    {
        $autre = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/produits', $this->payload(['user_id' => $autre->id]))
            ->assertCreated()
            ->assertJsonPath('data.user_id', $this->user->id);

        $this->assertDatabaseHas('produits', ['user_id' => $this->user->id, 'nom' => 'Huile d\'olive']);
    }

    public function test_create_produit_validation(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/produits', $this->payload(['prix' => -1, 'region_id' => 9999, 'nom' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'prix', 'region_id']);
    }

    public function test_owner_can_update_produit(): void
    {
        $produit = Produit::factory()->create(['user_id' => $this->user->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson('/api/produits/'.$produit->id, $this->payload(['nom' => 'Nom modifié']))
            ->assertOk()
            ->assertJsonPath('data.nom', 'Nom modifié');
    }

    public function test_non_owner_cannot_update_produit(): void
    {
        $produit = Produit::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson('/api/produits/'.$produit->id, $this->payload())
            ->assertForbidden();
    }

    public function test_owner_can_delete_produit(): void
    {
        $produit = Produit::factory()->create(['user_id' => $this->user->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/produits/'.$produit->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('produits', ['id' => $produit->id]);
    }

    public function test_non_owner_cannot_delete_produit(): void
    {
        $produit = Produit::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/produits/'.$produit->id)
            ->assertForbidden();
    }
}
