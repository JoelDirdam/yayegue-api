<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_siempre_devuelve_200(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'noexiste@ejemplo.com',
        ]);

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Si ese email está registrado, recibirás un enlace de recuperación.'
            );

        User::factory()->create(['email' => 'existe@ejemplo.com']);

        $responseExisting = $this->postJson('/api/auth/forgot-password', [
            'email' => 'existe@ejemplo.com',
        ]);

        $responseExisting->assertOk();
    }

    public function test_reset_con_token_valido_cambia_contrasena(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@ejemplo.com',
            'password' => Hash::make('Password123!'),
        ]);

        $token = Password::createToken($user);

        $response = $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@ejemplo.com',
            'password' => 'NuevaPassword123!',
            'password_confirmation' => 'NuevaPassword123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Contraseña restablecida correctamente.');

        $this->assertTrue(Hash::check('NuevaPassword123!', $user->fresh()->password));
    }

    public function test_reset_con_token_invalido_devuelve_422(): void
    {
        User::factory()->create(['email' => 'reset@ejemplo.com']);

        $response = $this->postJson('/api/auth/reset-password', [
            'token' => 'token-invalido',
            'email' => 'reset@ejemplo.com',
            'password' => 'NuevaPassword123!',
            'password_confirmation' => 'NuevaPassword123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors']);
    }
}
