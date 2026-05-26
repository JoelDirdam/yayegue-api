<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_con_email_no_verificado_devuelve_403(): void
    {
        User::factory()->unverified()->create([
            'email' => 'no-verificado@ejemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'no-verificado@ejemplo.com',
            'password' => 'Password123!',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Debes verificar tu email antes de iniciar sesión.');
    }

    public function test_credenciales_incorrectas_devuelven_401(): void
    {
        User::factory()->create([
            'email' => 'usuario@ejemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'usuario@ejemplo.com',
            'password' => 'incorrecta',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Credenciales incorrectas.');
    }

    public function test_login_exitoso_devuelve_token(): void
    {
        User::factory()->create([
            'email' => 'usuario@ejemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'usuario@ejemplo.com',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user'], 'message'])
            ->assertJsonPath('message', 'ok')
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_rate_limit_despues_de_11_intentos_devuelve_429(): void
    {
        User::factory()->create([
            'email' => 'usuario@ejemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        for ($i = 0; $i < 11; $i++) {
            $response = $this->postJson('/api/auth/login', [
                'email' => 'usuario@ejemplo.com',
                'password' => 'incorrecta',
            ]);
        }

        $response->assertStatus(429);
    }
}
