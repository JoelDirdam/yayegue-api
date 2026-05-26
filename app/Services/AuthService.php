<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AuthService
{
    /**
     * @param  array{name: string, email: string, password: string, business_name: string, business_slug: string}  $data
     * @return array{user: User, business: Business}
     */
    public function registerSpecialist(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Specialist,
            ]);

            $business = Business::query()->create([
                'user_id' => $user->id,
                'name' => $data['business_name'],
                'slug' => $data['business_slug'],
                'is_active' => true,
            ]);

            $user->update(['business_id' => $business->id]);
            $user->sendEmailVerificationNotification();

            return [
                'user' => $user->fresh(),
                'business' => $business,
            ];
        });
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function registerClient(array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Client,
        ]);

        $user->sendEmailVerificationNotification();

        return $user;
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{token: string, user: User}
     *
     * @throws ValidationException
     */
    public function login(array $credentials): array
    {
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciales incorrectas.'],
            ]);
        }

        if (! $user->hasVerifiedEmail()) {
            throw new InvalidArgumentException('Debes verificar tu email antes de iniciar sesión.');
        }

        $token = $user->createToken('api')->plainTextToken;

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatUser(User $user): array
    {
        $user->loadMissing('business');

        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
        ];

        if ($user->role === UserRole::Specialist && $user->business !== null) {
            $data['business'] = [
                'id' => $user->business->id,
                'name' => $user->business->name,
                'slug' => $user->business->slug,
            ];
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function formatUserSummary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatBusiness(Business $business): array
    {
        return [
            'id' => $business->id,
            'name' => $business->name,
            'slug' => $business->slug,
            'description' => $business->description,
            'phone' => $business->phone,
            'address' => $business->address,
            'city' => $business->city,
            'state' => $business->state,
            'is_active' => $business->is_active,
        ];
    }

}
