<?php

namespace App\Services\API\V1\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    public function login(string $email, string $password): ?array
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $this->tokenPayloadForUser($user);
    }

    public function register(array $data): array
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        return $this->tokenPayloadForUser($user);
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return;
        }

        $user->tokens()->whereKey($token->getKey())->delete();
    }

    /**
     * @return array{user: array<string, mixed>, token: string, token_type: string}
     */
    private function tokenPayloadForUser(User $user): array
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user->only(['id', 'name', 'email', 'created_at']),
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }
}
