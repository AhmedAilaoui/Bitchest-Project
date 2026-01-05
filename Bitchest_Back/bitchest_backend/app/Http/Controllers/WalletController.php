<?php

namespace App\Http\Controllers;

use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class WalletController extends Controller
{
    private WalletService $wallets;

    public function __construct(WalletService $wallets)
    {
        $this->wallets = $wallets;
    }

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->wallets->forUser($request->user());
        return $this->successResponse($wallet, 'Portefeuille récupéré avec succès');
    }
}
