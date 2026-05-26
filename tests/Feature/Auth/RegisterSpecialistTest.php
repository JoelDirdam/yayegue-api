<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterSpecialistTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_exitoso_crea_usuario_y_negocio(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/register/specialist', [
            'name' => 'María García',
            'email' => 'maria@ejemplo.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Salón María',
            'business_slug' => 'salon-maria',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Registro exitoso. Revisa tu email para verificar tu cuenta.')
            ->assertJsonPath('data.user.email', 'maria@ejemplo.com')
            ->assertJsonPath('data.business.slug', 'salon-maria')
            ->assertJsonMissingPath('data.user.password');

        $this->assertDatabaseHas('users', [
            'email' => 'maria@ejemplo.com',
            'role' => 'specialist',
        ]);
        $this->assertDatabaseHas('businesses', [
            'slug' => 'salon-maria',
        ]);
        $this->assertEquals(1, User::query()->count());
        $this->assertEquals(1, Business::query()->count());
    }

    public function test_email_duplicado_devuelve_422(): void
    {
        User::factory()->create(['email' => 'duplicado@ejemplo.com']);

        $response = $this->postJson('/api/auth/register/specialist', [
            'name' => 'Test',
            'email' => 'duplicado@ejemplo.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Negocio',
            'business_slug' => 'negocio-test',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_slug_duplicado_devuelve_422(): void
    {
        $user = User::factory()->specialist()->create();
        Business::factory()->create([
            'user_id' => $user->id,
            'slug' => 'slug-ocupado',
        ]);

        $response = $this->postJson('/api/auth/register/specialist', [
            'name' => 'Test',
            'email' => 'nuevo@ejemplo.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'business_name' => 'Negocio',
            'business_slug' => 'slug-ocupado',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['business_slug']);
    }

    public function test_campos_requeridos_faltantes_devuelven_422(): void
    {
        $response = $this->postJson('/api/auth/register/specialist', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'business_name', 'business_slug']);
    }
}
