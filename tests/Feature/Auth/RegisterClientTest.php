<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_exitoso(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register/client', [
            'name' => 'Juan Pérez',
            'email' => 'juan@ejemplo.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'juan@ejemplo.com')
            ->assertJsonPath('data.user.role', 'client')
            ->assertJsonMissingPath('data.user.password');

        $this->assertDatabaseHas('users', [
            'email' => 'juan@ejemplo.com',
            'role' => 'client',
        ]);
    }

    public function test_email_duplicado_devuelve_422(): void
    {
        User::factory()->create(['email' => 'duplicado@ejemplo.com']);

        $response = $this->postJson('/api/auth/register/client', [
            'name' => 'Test',
            'email' => 'duplicado@ejemplo.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_campos_faltantes_devuelven_422(): void
    {
        $response = $this->postJson('/api/auth/register/client', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }
}
