<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private $auth;

    public function __construct(AuthService $auth)
    {
        $this->auth = $auth;
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:8|confirmed',
            'photo'      => 'nullable|string|max:500',
            'role'       => 'nullable|string|in:user,admin',
        ]);

        try {
            $user = $this->auth->register($data);
            $token = $user->createToken('api-token')->plainTextToken;
            return $this->successResponse(
                ['user' => $user, 'token' => $token],
                'Inscription réussie',
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $res = $this->auth->login($data);
            return $this->successResponse($res, 'Connexion réussie');
        } catch (ValidationException $e) {
            // Log pour debug
            \Illuminate\Support\Facades\Log::info('Login failed', [
                'email' => $data['email'],
                'errors' => $e->errors()
            ]);
            return $this->errorResponse('Identifiants invalides', $e->errors(), 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Login error', [
                'email' => $data['email'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            return $this->errorResponse('Erreur lors de la connexion: ' . $e->getMessage(), null, 500);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->auth->logout($user);
        return response()->json(['message' => 'Déconnecté.']);
    }

    /**
     * Obtenir le profil de l'utilisateur connecté
     */
    public function getProfile(Request $request): JsonResponse
    {
        $user = $request->user()->load('wallet');
        return $this->successResponse(['user' => $user], 'Profil récupéré avec succès');
    }

    /**
     * Modifier le profil utilisateur
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name'  => 'sometimes|string|max:255',
            'photo'      => 'sometimes|nullable|string',
            'phone'      => 'sometimes|nullable|string|max:20',
        ]);

        try {
            $user->update($data);
            return $this->successResponse(['user' => $user], 'Profil mis à jour avec succès');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }

    /**
     * Changer le mot de passe
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        try {
            // Vérifier l'ancien mot de passe
            if (!Hash::check($data['current_password'], $user->password)) {
                return $this->errorResponse('Le mot de passe actuel est incorrect', null, 422);
            }

            // Mettre à jour le mot de passe
            $user->update([
                'password' => Hash::make($data['new_password'])
            ]);

            // Révoquer tous les tokens
            $user->tokens()->delete();

            return $this->successResponse(
                null,
                'Mot de passe changé avec succès. Veuillez vous reconnecter.'
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }
}
