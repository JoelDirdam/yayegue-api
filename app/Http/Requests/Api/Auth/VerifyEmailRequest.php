<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Auth;

use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

class VerifyEmailRequest extends EmailVerificationRequest
{
    public function user($guard = null): User
    {
        $user = User::query()->find($this->route('id'));

        if ($user === null) {
            abort(403, 'Enlace de verificación inválido o expirado.');
        }

        return $user;
    }
}
