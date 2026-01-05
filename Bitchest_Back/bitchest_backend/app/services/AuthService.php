<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class AuthService
{
    public function login(array $data): array
    {
        $user = User::where('email', trim(strtolower($data['email'] ?? '')))->first();

        if (!$user || ! Hash::check($data['password'] ?? '', $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email ou mot de passe incorrect.',
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    /** facultatif si tu veux créer un user côté back */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'email'      => trim(strtolower($data['email'])),
                'password'   => Hash::make($data['password']),
                'role'       => $data['role'] ?? 'user',
                'photo'      => $data['photo'] ?? null,
            ]);

            Wallet::create([
                'user_id'         => $user->id,
                'balance'         => 500.00,
                'currency'        => 'EUR',
                'public_address'  => 'pub_' . uniqid(),
                'private_address' => 'priv_' . uniqid(),
            ]);

            return $user;
        });
    }
}
