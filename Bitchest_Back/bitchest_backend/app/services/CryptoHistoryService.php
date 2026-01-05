<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\CryptoPriceHistory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CryptoHistoryService
{
    /**
     * Récupère l'historique des prix pour une cryptomonnaie
     * 
     * @param int $cryptoId
     * @param int $days Nombre de jours (max 30 par défaut, peut être étendu)
     * @return Collection
     */
    public function getHistory(int $cryptoId, int $days = 7): Collection
    {
        // Limiter entre 1 et 30 jours (24h, 7j, 30j max)
        $days = min(max($days, 1), 30);
        
        $crypto = Cryptocurrency::findOrFail($cryptoId);
        
        $history = CryptoPriceHistory::where('cryptocurrency_id', $cryptoId)
            ->lastDays($days)
            ->orderBy('date', 'asc')
            ->get();

        // Si pas assez de données, générer des données synthétiques pour les jours manquants
        if ($history->count() < $days) {
            $history = $this->fillMissingDays($crypto, $history, $days);
        }

        return $history->map(function ($item) {
            return [
                'date' => $item->date->format('Y-m-d'),
                'price' => (float) $item->price,
            ];
        });
    }

    /**
     * Récupère les statistiques pour une cryptomonnaie
     * 
     * @param int $cryptoId
     * @param string $window Fenêtre de temps (30d, 7d, 90d)
     * @return array
     */
    public function getStats(int $cryptoId, string $window = '30d'): array
    {
        $days = $this->parseWindow($window);
        $crypto = Cryptocurrency::findOrFail($cryptoId);
        
        $history = CryptoPriceHistory::where('cryptocurrency_id', $cryptoId)
            ->lastDays($days)
            ->orderBy('date', 'asc')
            ->get();

        // Si pas assez de données, générer des données synthétiques
        if ($history->count() < $days) {
            $history = $this->fillMissingDays($crypto, $history, $days);
        }

        if ($history->isEmpty()) {
            return $this->getDefaultStats($crypto);
        }

        $prices = $history->pluck('price');
        $firstPrice = $history->first()->price;
        $lastPrice = $history->last()->price;
        
        // Calcul de la volatilité (écart-type)
        $avg = $prices->avg();
        $variance = $prices->map(function ($price) use ($avg) {
            return pow($price - $avg, 2);
        })->avg();
        $volatility = sqrt($variance);

        // Sparkline (mini graphique) - 30 points max
        $sparkline = $history->take(30)->pluck('price')->values()->toArray();

        return [
            'price_change_pct' => $firstPrice > 0 
                ? round((($lastPrice - $firstPrice) / $firstPrice) * 100, 2) 
                : 0,
            'min' => round((float) $prices->min(), 8),
            'max' => round((float) $prices->max(), 8),
            'avg' => round((float) $avg, 8),
            'volatility' => round((float) $volatility, 8),
            'sparkline' => $sparkline,
            'period' => $window,
            'data_points' => $history->count(),
        ];
    }

    /**
     * Remplit les jours manquants avec des données synthétiques
     */
    private function fillMissingDays(Cryptocurrency $crypto, Collection $existing, int $days): Collection
    {
        $startDate = now()->subDays($days - 1)->startOfDay();
        $endDate = now()->endOfDay();
        $filled = collect();

        // Créer un map des dates existantes pour accès rapide
        $existingMap = $existing->keyBy(function ($item) {
            return $item->date->format('Y-m-d');
        });

        $currentPrice = $crypto->current_price;
        
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dateKey = $date->format('Y-m-d');
            
            if ($existingMap->has($dateKey)) {
                $filled->push($existingMap->get($dateKey));
            } else {
                // Générer des données synthétiques
                $variation = \Database\Seeders\CotationGenerator::getCotationFor($crypto->name);
                $normalizedVariation = max(-0.05, min(0.05, $variation / 100));
                $price = max(0.00000001, $currentPrice * (1 + $normalizedVariation));
                
                $filled->push(new CryptoPriceHistory([
                    'cryptocurrency_id' => $crypto->id,
                    'date' => $date->copy(),
                    'price' => round($price, 8),
                ]));
                
                $currentPrice = $price;
            }
        }

        return $filled;
    }

    /**
     * Parse la fenêtre de temps (30d, 7d, 90d)
     */
    private function parseWindow(string $window): int
    {
        if (preg_match('/(\d+)d/i', $window, $matches)) {
            return (int) $matches[1];
        }
        return 30; // Par défaut 30 jours
    }

    /**
     * Retourne des statistiques par défaut si pas de données
     */
    private function getDefaultStats(Cryptocurrency $crypto): array
    {
        return [
            'price_change_pct' => 0,
            'min' => (float) $crypto->current_price,
            'max' => (float) $crypto->current_price,
            'avg' => (float) $crypto->current_price,
            'volatility' => 0,
            'volume_sum' => 0,
            'sparkline' => [],
            'period' => '30d',
            'data_points' => 0,
        ];
    }
}

