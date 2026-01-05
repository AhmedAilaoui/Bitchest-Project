<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Mail\AccountCreationMail;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Lister tous les utilisateurs
     */
    public function index(): JsonResponse
    {
        $users = User::with('wallet:id,user_id,balance,currency')->get([
            'id',
            'first_name',
            'last_name',
            'email',
            'role',
            'created_at'
        ]);

        return $this->successResponse($users, 'Utilisateurs récupérés avec succès');
    }

    /**
     * Voir les détails d'un utilisateur
     */
    public function show(int $id): JsonResponse
    {
        $user = User::with('wallet:id,user_id,balance,currency')
            ->findOrFail($id);

        return $this->successResponse(['user' => $user], 'Utilisateur récupéré avec succès');
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'password'   => 'required|string|min:8|confirmed',
            'role'       => 'required|in:user,admin',
        ]);

        try {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name'  => $data['last_name'],
                'email'      => strtolower($data['email']),
                'password'   => Hash::make($data['password']),
                'role'       => $data['role'],
            ]);

            // Créer le portefeuille uniquement pour les utilisateurs (pas pour les admins)
            if ($data['role'] === 'user') {
                Wallet::create([
                    'user_id'         => $user->id,
                    'balance'         => 500.00,
                    'currency'        => 'EUR',
                    'public_address'  => 'pub_' . uniqid(),
                    'private_address' => 'priv_' . uniqid(),
                ]);
            }

            // Envoyer un email avec les identifiants si c'est un utilisateur
            if ($data['role'] === 'user') {
                try {
                    Mail::to($user->email)->send(
                        new AccountCreationMail($user->email, $data['password'], $user->first_name)
                    );
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi de l\'email de création de compte', [
                        'email' => $user->email,
                        'error' => $e->getMessage()
                    ]);
                    // Ne pas faire échouer la création si l'email échoue
                }
            }

            return $this->successResponse(
                ['user' => $user->load('wallet')],
                'Utilisateur créé avec succès',
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        }
    }

    /**
     * Modifier un utilisateur
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'first_name' => 'sometimes|string|max:255',
            'last_name'  => 'sometimes|string|max:255',
            'email'      => 'sometimes|email|unique:users,email,' . $id,
            'role'       => 'sometimes|in:user,admin',
        ]);

        try {
            $user->update($data);

            return $this->successResponse(
                ['user' => $user],
                'Utilisateur modifié avec succès'
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        }
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Empêcher la suppression de l'utilisateur admin principal
        if ($user->role === 'admin' && User::where('role', 'admin')->count() === 1) {
            return $this->errorResponse(
                'Impossible de supprimer le dernier administrateur',
                null,
                403
            );
        }

        $user->delete();

        return $this->successResponse(null, 'Utilisateur supprimé avec succès');
    }

    /**
     * Mettre à jour le profil de l'utilisateur connecté (sans ID)
     */
    public function updateProfile(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return $this->errorResponse('Utilisateur non authentifié', null, 401);
            }

            $data = $request->validate([
                'first_name' => 'sometimes|string|max:255',
                'last_name'  => 'sometimes|string|max:255',
                'photo'      => 'sometimes|nullable|string',
                'phone'      => 'sometimes|nullable|string|max:20',
            ]);

            // Nettoyer les données vides pour phone
            if (array_key_exists('phone', $data)) {
                if ($data['phone'] !== null && is_string($data['phone'])) {
                    $data['phone'] = trim($data['phone']);
                    if (empty($data['phone'])) {
                        $data['phone'] = null;
                    }
                }
            }

            // Ne mettre à jour que les champs présents dans la requête
            \Illuminate\Support\Facades\Log::info('Tentative de mise à jour', [
                'data_to_update' => $data,
                'user_fillable' => $user->getFillable()
            ]);

            $user->fill($data);
            $user->save();

            \Illuminate\Support\Facades\Log::info('Mise à jour réussie');

            // Recharger l'utilisateur avec toutes les données
            $user->refresh();

            return $this->successResponse(
                ['user' => $user],
                'Profil mis à jour avec succès'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('Erreur de validation', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Erreur SQL lors de la mise à jour du profil', [
                'message' => $e->getMessage(),
                'sql' => $e->getSql(),
                'bindings' => $e->getBindings(),
                'data' => $request->all(),
            ]);
            return $this->errorResponse('Erreur de base de données: ' . $e->getMessage(), null, 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de la mise à jour du profil', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $request->all(),
                'user_id' => optional($request->user())->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return $this->errorResponse('Erreur lors de la mise à jour: ' . $e->getMessage(), null, 422);
        }
    }

    /**
     * Changer le mot de passe de l'utilisateur connecté
     */
    public function updatePassword(Request $request): JsonResponse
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
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }

    /**
     * Récupérer les transactions d'un utilisateur (pour admin)
     */
    public function getUserTransactions(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $wallet = Wallet::where('user_id', $user->id)->first();

        if (!$wallet) {
            return $this->successResponse([
                'transactions' => [],
                'stats' => [
                    'total_transactions' => 0,
                    'total_buy' => 0,
                    'total_sell' => 0,
                    'cancelled' => 0
                ]
            ], 'Aucune transaction trouvée');
        }

        $transactions = Transaction::where('wallet_id', $wallet->id)
            ->with(['cryptocurrency:id,name,symbol,image'])
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($tx) use ($user) {
                return [
                    'id' => $tx->id,
                    'userId' => $user->id,
                    'type' => $tx->type === 'BUY' ? 'Buy' : 'Sell',
                    'icon' => $tx->type === 'BUY' ? '📈' : '📉',
                    'crypto_id' => $tx->cryptocurrency_id,
                    'cryptoName' => $tx->cryptocurrency->name ?? 'Inconnu',
                    'symbol' => $tx->cryptocurrency->symbol ?? '',
                    'quantity' => (float) $tx->quantity,
                    'amount' => number_format((float) $tx->quantity * (float) $tx->price, 2) . ' €',
                    'price' => (float) $tx->price,
                    'total_value' => (float) $tx->quantity * (float) $tx->price,
                    'date' => $tx->date->toISOString(),
                    'status' => 'Complété',
                ];
            });

        // Calculer les statistiques
        $totalBuy = $transactions->where('type', 'Buy')->sum('total_value');
        $totalSell = $transactions->where('type', 'Sell')->sum('total_value');

        return $this->successResponse([
            'transactions' => $transactions,
            'stats' => [
                'total_transactions' => $transactions->count(),
                'total_buy' => round($totalBuy, 2),
                'total_sell' => round($totalSell, 2),
                'cancelled' => 0
            ]
        ], 'Transactions récupérées avec succès');
    }
}
