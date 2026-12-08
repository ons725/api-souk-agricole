<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Produit;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnonceApiTest extends TestCase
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
            'titre' => 'Huile d\'olive à vendre',
            'description' => 'Huile d\'olive extra vierge, vente en gros et au détail.',
            'prix' => 24.00,
            'quantite' => 50,
            'produit_id' => Produit::factory()->create(['user_id' => $this->user->id])->id,
            'region_id' => Region::factory()->create()->id,
        ], $overrides);
    }

    public function test_annonces_index_is_public_and_paginated(): void
    {
        Annonce::factory(3)->create(['user_id' => $this->user->id]);

        $this->getJson('/api/annonces')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_annonces_index_excludes_inactive_by_default(): void
    {
        Annonce::factory()->create(['user_id' => $this->user->id, 'actif' => true]);
        Annonce::factory()->inactive()->create(['user_id' => $this->user->id]);

        $this->getJson('/api/annonces')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_annonces_filters(): void
    {
        $sfax = Region::factory()->create(['slug' => 'sfax']);
        $produit = Produit::factory()->create(['user_id' => $this->user->id]);
        Annonce::factory()->create(['user_id' => $this->user->id, 'region_id' => $sfax->id, 'produit_id' => $produit->id, 'titre' => 'Huile premium']);
        Annonce::factory()->create(['user_id' => $this->user->id, 'titre' => 'Autre annonce']);

        $this->getJson('/api/annonces?region=sfax')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/annonces?produit='.$produit->id)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/annonces?search=premium')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/annonces?per_page=1')->assertOk()->assertJsonPath('meta.per_page', 1);
    }

    public function test_annonces_index_validation(): void
    {
        $this->getJson('/api/annonces?region=introuvable')->assertUnprocessable();
        $this->getJson('/api/annonces?produit=9999')->assertUnprocessable();
        $this->getJson('/api/annonces?per_page=51')->assertUnprocessable();
    }

    public function test_annonce_show_active_and_404(): void
    {
        $annonce = Annonce::factory()->create(['user_id' => $this->user->id, 'titre' => 'Visible']);

        $this->getJson('/api/annonces/'.$annonce->id)
            ->assertOk()
            ->assertJsonPath('data.titre', 'Visible');

        $this->getJson('/api/annonces/9999')->assertNotFound();
    }

    public function test_inactive_annonce_hidden_from_guests_but_visible_to_owner(): void
    {
        $annonce = Annonce::factory()->inactive()->create(['user_id' => $this->user->id]);

        $this->getJson('/api/annonces/'.$annonce->id)->assertNotFound();

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/annonces/'.$annonce->id)
            ->assertOk();
    }

    public function test_create_annonce_requires_a_token(): void
    {
        $this->postJson('/api/annonces', $this->payload())->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_annonce_as_seller(): void
    {
        $autre = User::factory()->create();

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/annonces', $this->payload(['user_id' => $autre->id]))
            ->assertCreated()
            ->assertJsonPath('data.vendeur.id', $this->user->id);

        $this->assertDatabaseHas('annonces', ['user_id' => $this->user->id]);
    }

    public function test_create_annonce_validation(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/annonces', $this->payload([
                'titre' => '',
                'description' => 'Court',
                'prix' => -5,
                'quantite' => -1,
                'produit_id' => 9999,
                'region_id' => 9999,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['titre', 'description', 'prix', 'quantite', 'produit_id', 'region_id']);
    }

    public function test_owner_can_update_annonce(): void
    {
        $annonce = Annonce::factory()->create(['user_id' => $this->user->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->patchJson('/api/annonces/'.$annonce->id, $this->payload(['titre' => 'Titre modifié']))
            ->assertOk()
            ->assertJsonPath('data.titre', 'Titre modifié');
    }

    public function test_non_owner_cannot_update_annonce(): void
    {
        $annonce = Annonce::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson('/api/annonces/'.$annonce->id, $this->payload())
            ->assertForbidden();
    }

    public function test_owner_can_delete_annonce(): void
    {
        $annonce = Annonce::factory()->create(['user_id' => $this->user->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/annonces/'.$annonce->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('annonces', ['id' => $annonce->id]);
    }

    public function test_non_owner_cannot_delete_annonce(): void
    {
        $annonce = Annonce::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/annonces/'.$annonce->id)
            ->assertForbidden();
    }
}
