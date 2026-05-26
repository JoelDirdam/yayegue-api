<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_valido_verifica_email(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'auth.verification.verify',
            now()->addHour(),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $response = $this->getJson($url);

        $response->assertOk()
            ->assertJsonPath('message', 'Email verificado correctamente.');

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_link_invalido_o_expirado_devuelve_403(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->getJson("/api/auth/verify-email/{$user->id}/invalid-hash");

        $response->assertForbidden();
    }
}
