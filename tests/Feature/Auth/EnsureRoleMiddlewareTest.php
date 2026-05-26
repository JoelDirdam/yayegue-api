<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnsureRoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:specialist'])
            ->get('/api/test/specialist-only', fn () => response()->json(['message' => 'ok']));
    }

    public function test_client_no_puede_acceder_a_ruta_specialist(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        Sanctum::actingAs($client);

        $response = $this->getJson('/api/test/specialist-only');

        $response->assertForbidden()
            ->assertJsonPath('message', 'Unauthorized.');
    }

    public function test_specialist_puede_acceder_a_ruta_specialist(): void
    {
        $specialist = User::factory()->specialist()->create();
        Sanctum::actingAs($specialist);

        $response = $this->getJson('/api/test/specialist-only');

        $response->assertOk();
    }
}
