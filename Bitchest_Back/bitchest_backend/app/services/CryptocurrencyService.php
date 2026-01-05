<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use App\Models\Transaction;
use Illuminate\Support\Collection;

class CryptocurrencyService
{
    public function listCurrent(): Collection
    {
        return Cryptocurrency::query()
            ->orderByDesc('market_cap')
            ->get(['id', 'name', 'symbol', 'image', 'current_price', 'change24h', 'market_cap', 'in_stock']);
    }

    public function getWithHistory(int $id): array
    {
        $crypto = Cryptocurrency::findOrFail($id);

        // historique synthétique (30 jours) basé sur le prix courant
        $history = $this->syntheticHistory($crypto->current_price, 30);

        // stats simples (min/max/avg)
        $prices = collect($history)->pluck('price');
        $stats = [
            'min'   => (float) $prices->min(),
            'max'   => (float) $prices->max(),
            'avg'   => round($prices->avg(), 8),
            'days'  => count($history),
        ];

        return [
            'crypto'  => $crypto,
            'history' => $history,
            'stats'   => $stats,
        ];
    }

    /** génère un "random walk" doux autour du prix actuel */
    protected function syntheticHistory(float $current, int $days = 30): array
    {
        $out = [];
        $price = $current;
        for ($i = $days - 1; $i >= 0; $i--) {
            // petite variation [-2%, +2%]
            $delta = (mt_rand(-20, 20) / 1000.0); // +-2.0%
            $price = max(0.00000001, $price * (1.0 + $delta));
            $out[] = [
                'date'  => now()->subDays($i)->toDateString(),
                'price' => round($price, 8),
            ];
        }
        // force dernier jour ≈ current
        $out[$days - 1]['price'] = round($current, 8);
        return $out;
    }
}