<?php

namespace App\Http\Controllers;

use App\Services\CryptocurrencyService;
use App\Services\CryptoHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CryptocurrencyController extends Controller
{
    private CryptocurrencyService $cryptos;
    private CryptoHistoryService $historyService;

    public function __construct(CryptocurrencyService $cryptos, CryptoHistoryService $historyService)
    {
        $this->cryptos = $cryptos;
        $this->historyService = $historyService;
    }

    public function index(): JsonResponse
    {
        $cryptos = $this->cryptos->listCurrent();
        return $this->successResponse($cryptos, 'Cryptomonnaies récupérées avec succès');
    }

    public function show(int $id): JsonResponse
    {
        $crypto = $this->cryptos->getWithHistory($id);
        return $this->successResponse(['crypto' => $crypto], 'Cryptomonnaie récupérée avec succès');
    }

    /**
     * Récupère l'historique des prix pour une cryptomonnaie
     * GET /api/cryptos/{id}/history?days=30
     */
    public function history(Request $request, int $id): JsonResponse
    {
        $days = (int) $request->query('days', 7);
        $days = min(max($days, 1), 30); // Limiter entre 1 et 30 jours (24h, 7j, 30j max)
        
        $history = $this->historyService->getHistory($id, $days);
        
        return $this->successResponse([
            'crypto_id' => $id,
            'days' => $days,
            'history' => $history,
        ], 'Historique récupéré avec succès');
    }

    /**
     * Récupère les statistiques pour une cryptomonnaie
     * GET /api/cryptos/{id}/stats?window=30d
     */
    public function stats(Request $request, int $id): JsonResponse
    {
        $window = $request->query('window', '30d');
        
        $stats = $this->historyService->getStats($id, $window);
        
        return $this->successResponse([
            'crypto_id' => $id,
            'stats' => $stats,
        ], 'Statistiques récupérées avec succès');
    }
}
