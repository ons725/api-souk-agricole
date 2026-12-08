<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionApiTest extends TestCase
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

    public function test_regions_index_is_public(): void
    {
        Region::factory()->create(['nom' => 'Sidi Bouzid', 'slug' => 'sidi-bouzid']);

        $this->getJson('/api/regions')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'sidi-bouzid')
            ->assertJsonStructure(['data' => [['id', 'nom', 'slug', 'produits_count', 'annonces_count']]]);
    }

    public function test_region_show_by_slug_and_404(): void
    {
        Region::factory()->create(['slug' => 'sfax']);

        $this->getJson('/api/regions/sfax')->assertOk()->assertJsonPath('data.slug', 'sfax');
        $this->getJson('/api/regions/introuvable')->assertNotFound();
    }

    public function test_create_region_requires_a_token(): void
    {
        $this->postJson('/api/regions', ['nom' => 'Tunis', 'slug' => 'tunis'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_region(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/regions', ['nom' => 'Tunis', 'slug' => 'tunis', 'description' => 'Capitale'])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'tunis');

        $this->assertDatabaseHas('regions', ['slug' => 'tunis']);
    }

    public function test_create_region_validation(): void
    {
        Region::factory()->create(['nom' => 'Sfax', 'slug' => 'sfax']);

        $headers = ['Authorization' => 'Bearer '.$this->token];

        $this->withHeaders($headers)
            ->postJson('/api/regions', ['nom' => 'Sfax', 'slug' => 'sfax'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'slug']);

        $this->withHeaders($headers)
            ->postJson('/api/regions', ['slug' => 'Slug Invalide'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nom', 'slug']);
    }

    public function test_authenticated_user_can_update_region(): void
    {
        $region = Region::factory()->create(['nom' => 'Ancien nom', 'slug' => 'ancien-nom']);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson('/api/regions/ancien-nom', ['nom' => 'Nouveau nom', 'slug' => 'nouveau-nom'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'nouveau-nom');
    }

    public function test_update_region_requires_a_token(): void
    {
        $region = Region::factory()->create(['slug' => 'sfax']);

        $this->putJson('/api/regions/sfax', ['nom' => 'Sfax', 'slug' => 'sfax'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_delete_empty_region(): void
    {
        $region = Region::factory()->create(['slug' => 'vide']);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/regions/vide')
            ->assertNoContent();

        $this->assertDatabaseMissing('regions', ['id' => $region->id]);
    }

    public function test_region_with_annonce_cannot_be_deleted(): void
    {
        $region = Region::factory()->create(['slug' => 'occupee']);
        Annonce::factory()->create(['region_id' => $region->id, 'user_id' => $this->user->id]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson('/api/regions/occupee')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['region']);
    }
}
