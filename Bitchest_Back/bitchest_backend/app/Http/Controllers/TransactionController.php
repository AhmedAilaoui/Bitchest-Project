<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $wallet = Wallet::where('user_id', $request->user()->id)->first();

        if (!$wallet) {
            return $this->successResponse([], 'Aucune transaction trouvée');
        }

        $transactions = Transaction::whereHas('cryptoWallet', function ($query) use ($wallet) {
            $query->where('wallet_id', $wallet->id);
        })
            ->with(['cryptoWallet.cryptocurrency:id,name,symbol,image'])
            ->orderBy('date', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'type' => $tx->type === 'BUY' ? 'Achat' : 'Vente',
                    'crypto_id' => $tx->cryptoWallet->cryptocurrency_id ?? null,
                    'crypto_name' => $tx->cryptoWallet->cryptocurrency->name ?? 'Inconnu',
                    'symbol' => $tx->cryptoWallet->cryptocurrency->symbol ?? '',
                    'quantity' => (float) $tx->quantity,
                    'price' => (float) $tx->price,
                    'total_value' => (float) $tx->quantity * (float) $tx->price,
                    'date' => $tx->date->toISOString(),
                    'status' => 'Complété',
                ];
            });

        return $this->successResponse($transactions, 'Transactions récupérées avec succès');
    }
}
