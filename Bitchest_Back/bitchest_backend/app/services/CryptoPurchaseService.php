<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\CryptoWallet;
use App\Models\Cryptocurrency;
use App\Models\Transaction;
use App\Services\NotificationService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class CryptoPurchaseService
{
    private NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Achète une quantité $qty d'une crypto pour l'utilisateur.
     * - Vérifie le solde
     * - Décrémente le cash
     * - Upsert la quantité de la crypto dans le wallet
     * - Crée une transaction BUY
     */
    public function buy(User $user, int $cryptoId, float $qty): Transaction
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'La quantité doit être positive.']);
        }

        // Les admins ne peuvent pas faire de transactions
        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['user' => 'Les administrateurs ne peuvent pas effectuer de transactions.']);
        }

        return DB::transaction(function () use ($user, $cryptoId, $qty) {
            // Créer le wallet uniquement pour les utilisateurs (rôle 'user')
            $wallet = Wallet::lockForUpdate()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'balance'         => 500.00,
                    'currency'        => 'EUR',
                    'public_address'  => 'pub_' . uniqid(),
                    'private_address' => 'priv_' . uniqid(),
                ]
            );

            $crypto = Cryptocurrency::findOrFail($cryptoId);

            // ✅ NOUVEAU : Vérifier que la crypto est disponible
            if (!$crypto->in_stock) {
                throw ValidationException::withMessages(['crypto' => 'Cette crypto n\'est pas disponible à l\'achat.']);
            }

            $price   = (float)$crypto->current_price;
            $costEUR = round($qty * $price, 8);

            if ($wallet->balance < $costEUR) {
                throw ValidationException::withMessages(['balance' => 'Solde insuffisant.']);
            }

            // Décrémente le cash
            $wallet->balance = round($wallet->balance - $costEUR, 2);
            $wallet->save();

            // Upsert quantité
            $cw = CryptoWallet::firstOrNew([
                'wallet_id'        => $wallet->id,
                'cryptocurrency_id' => $crypto->id,
            ]);

            $cw->quantity = round(((float)$cw->quantity) + $qty, 10);
            $cw->save();

            // Transaction BUY
            $transaction = Transaction::create([
                'crypto_wallet_id' => $cw->id,
                'type'             => 'BUY',
                'quantity'         => $qty,
                'price'            => $price,
                'date'             => now(),
            ]);

            // Créer une notification pour l'utilisateur
            $this->notificationService->notify(
                $user->id,
                "✅ Achat effectué : {$qty} {$crypto->symbol} pour " . number_format($costEUR, 2) . " €"
            );

            return $transaction;
        });
    }

    /** (optionnel) Vente */
    public function sell(User $user, int $cryptoId, float $qty): Transaction
    {
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'La quantité doit être positive.']);
        }

        // Les admins ne peuvent pas faire de transactions
        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['user' => 'Les administrateurs ne peuvent pas effectuer de transactions.']);
        }

        return DB::transaction(function () use ($user, $cryptoId, $qty) {
            $wallet = Wallet::lockForUpdate()->where('user_id', $user->id)->firstOrFail();
            $crypto = Cryptocurrency::findOrFail($cryptoId);

            $cw = CryptoWallet::lockForUpdate()->where([
                'wallet_id'         => $wallet->id,
                'cryptocurrency_id' => $crypto->id,
            ])->first();

            if (!$cw || $cw->quantity < $qty) {
                throw ValidationException::withMessages(['quantity' => 'Quantité insuffisante à la vente.']);
            }

            $price    = (float)$crypto->current_price;
            $revenue  = round($qty * $price, 8);

            // Incrémente le cash
            $wallet->balance = round($wallet->balance + $revenue, 2);
            $wallet->save();

            // Décrémente la quantité
            $cw->quantity = round($cw->quantity - $qty, 10);

            // ✅ NOUVEAU : Supprimer le holding si quantité = 0
            if ($cw->quantity <= 0) {
                $cw->delete();
            } else {
                $cw->save();
            }

            $transaction = Transaction::create([
                'crypto_wallet_id' => $cw->id,
                'type'             => 'SELL',
                'quantity'         => $qty,
                'price'            => $price,
                'date'             => now(),
            ]);

            // Créer une notification pour l'utilisateur
            $this->notificationService->notify(
                $user->id,
                "💰 Vente effectuée : {$qty} {$crypto->symbol} pour " . number_format($revenue, 2) . " €"
            );

            return $transaction;
        });
    }
}
