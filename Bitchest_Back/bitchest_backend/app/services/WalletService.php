<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\CryptoWallet;
use App\Models\Cryptocurrency;

class WalletService
{
    public function forUser(User $user): array
    {
        // Les admins n'ont pas de wallet
        if ($user->isAdmin()) {
            return [
                'wallet'       => null,
                'holdings'     => [],
                'total_value'  => 0,
                'cash_balance' => 0,
                'currency'     => 'EUR',
            ];
        }

        // Créer le wallet uniquement pour les utilisateurs (rôle 'user')
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'balance'         => 500.00,
                'currency'        => 'EUR',
                'public_address'  => 'pub_' . uniqid(),
                'private_address' => 'priv_' . uniqid(),
            ]
        );

        // Si le wallet existe mais a 0€, le mettre à jour à 500€ (bonus de bienvenue)
        if ($wallet->balance == 0.00 && $wallet->wasRecentlyCreated === false) {
            $wallet->update(['balance' => 500.00]);
            $wallet->refresh();
        }

        $items = CryptoWallet::query()
            ->where('wallet_id', $wallet->id)
            ->with(['cryptocurrency:id,name,symbol,image,current_price'])
            ->get()
            ->map(function (CryptoWallet $cw) {
                $c = $cw->cryptocurrency;
                $value = (float)$cw->quantity * (float)$c->current_price;
                return [
                    'crypto_id' => $c->id,
                    'name'      => $c->name,
                    'symbol'    => $c->symbol,
                    'image'     => $c->image,
                    'quantity'  => (float)$cw->quantity,
                    'price'     => (float)$c->current_price,
                    'value'     => round($value, 8),
                ];
            })
            ->values();

        $totalValue = round($items->sum('value'), 8);

        return [
            'wallet'       => $wallet,
            'holdings'     => $items,
            'total_value'  => $totalValue,
            'cash_balance' => (float)$wallet->balance,
            'currency'     => $wallet->currency,
        ];
    }
}
