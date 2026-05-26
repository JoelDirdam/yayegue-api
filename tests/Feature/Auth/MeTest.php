<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_recibe_datos_y_negocio(): void
    {
        $user = User::factory()->specialist()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Salón Test',
            'slug' => 'salon-test',
        ]);
        $user->update(['business_id' => $business->id]);

        Sanctum::actingAs($user->fresh());

        $response = $this->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('data.role', 'specialist')
            ->assertJsonPath('data.business.name', 'Salón Test')
            ->assertJsonPath('data.business.slug', 'salon-test')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_client_recibe_datos_sin_negocio(): void
    {
        $user = User::factory()->create(['role' => UserRole::Client]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/me');

        $response->assertOk()
            ->assertJsonPath('data.role', 'client')
            ->assertJsonMissingPath('data.business');
    }

    public function test_sin_auth_devuelve_401(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertUnauthorized();
    }
}
