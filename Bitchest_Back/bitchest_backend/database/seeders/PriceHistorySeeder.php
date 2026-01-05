<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Cryptocurrency;
use App\Models\CryptoPriceHistory;
use Database\Seeders\CotationGenerator;
use Carbon\Carbon;

class PriceHistorySeeder extends Seeder
{
    /**
     * Nombre de jours d'historique à générer
     */
    private int $days = 90;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $cryptocurrencies = Cryptocurrency::all();

            if ($cryptocurrencies->isEmpty()) {
                $this->command->warn('Aucune cryptomonnaie trouvée. Veuillez d\'abord exécuter CryptocurrencySeeder.');
                return;
            }

            $this->command->info("Génération de {$this->days} jours d'historique pour " . $cryptocurrencies->count() . " cryptomonnaie(s)...");

            foreach ($cryptocurrencies as $crypto) {
                $this->generateHistoryForCrypto($crypto);
            }

            $this->command->info('Historique des prix généré avec succès !');
        });
    }

    /**
     * Génère l'historique des prix pour une cryptomonnaie
     */
    private function generateHistoryForCrypto(Cryptocurrency $crypto): void
    {
        // Prix de départ basé sur le prix actuel ou le prix initial
        $currentPrice = $crypto->current_price ?? CotationGenerator::getFirstCotation($crypto->name);
        $price = max($currentPrice, 0.01); // Minimum 0.01

        $startDate = Carbon::now()->subDays($this->days - 1)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $created = 0;
        $skipped = 0;

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            // Vérifier si une entrée existe déjà pour cette date
            $exists = CryptoPriceHistory::where('cryptocurrency_id', $crypto->id)
                ->where('date', $date->format('Y-m-d'))
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            // Générer une variation de prix réaliste
            $variation = CotationGenerator::getCotationFor($crypto->name);
            // Normaliser la variation entre -5% et +5%
            $normalizedVariation = max(-0.05, min(0.05, $variation / 100));

            // Prix pour ce jour
            $price = max(0.00000001, $price * (1 + $normalizedVariation));

            // Créer l'entrée d'historique
            CryptoPriceHistory::create([
                'cryptocurrency_id' => $crypto->id,
                'date' => $date->format('Y-m-d'),
                'price' => round($price, 8),
            ]);

            $created++;
        }

        $this->command->info("  ✓ {$crypto->name} ({$crypto->symbol}): {$created} entrées créées, {$skipped} ignorées");
    }
}
