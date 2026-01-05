<?php

namespace App\Console\Commands;

use App\Models\Cryptocurrency;
use App\Models\CryptoPriceHistory;
use Database\Seeders\CotationGenerator;
use Illuminate\Console\Command;
use Carbon\Carbon;

class GenerateCryptoHistoryCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crypto:generate-history {--days=30 : Nombre de jours à générer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère l\'historique des prix des cryptomonnaies pour les X derniers jours';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        $this->info("Génération de l'historique pour les {$days} derniers jours...");

        $cryptocurrencies = Cryptocurrency::where('in_stock', true)->get();

        if ($cryptocurrencies->isEmpty()) {
            $this->warn('Aucune cryptomonnaie active trouvée.');
            return 0;
        }

        $bar = $this->output->createProgressBar($cryptocurrencies->count());
        $bar->start();

        foreach ($cryptocurrencies as $crypto) {
            $this->generateHistoryForCrypto($crypto, $days);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ Historique généré avec succès pour {$cryptocurrencies->count()} cryptomonnaies!");

        return 0;
    }

    /**
     * Génère l'historique pour une cryptomonnaie
     */
    private function generateHistoryForCrypto(Cryptocurrency $crypto, int $days): void
    {
        $startDate = Carbon::today()->subDays($days - 1);

        // Récupérer le dernier prix historique s'il existe
        $lastHistory = CryptoPriceHistory::where('cryptocurrency_id', $crypto->id)
            ->orderBy('date', 'desc')
            ->first();

        // Déterminer le prix de départ
        if ($lastHistory) {
            $currentPrice = $lastHistory->price;
        } else {
            // Utiliser le prix actuel ou générer un prix initial
            $currentPrice = $crypto->current_price ?? CotationGenerator::getFirstCotation($crypto->name);
            // S'assurer que le prix minimum est raisonnable
            $currentPrice = max($currentPrice, 0.01);
        }

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i);

            // Vérifier si une entrée existe déjà
            $existing = CryptoPriceHistory::where('cryptocurrency_id', $crypto->id)
                ->whereDate('date', $date)
                ->first();

            if ($existing) {
                continue; // Passer au jour suivant
            }

            // Générer des variations réalistes
            $variation = CotationGenerator::getCotationFor($crypto->name);
            // Normaliser la variation entre -5% et +5%
            $normalizedVariation = max(-0.05, min(0.05, $variation / 100));
            $price = max(0.01, $currentPrice * (1 + $normalizedVariation));

            // Créer l'entrée
            CryptoPriceHistory::create([
                'cryptocurrency_id' => $crypto->id,
                'date' => $date,
                'price' => round($price, 8),
            ]);

            $currentPrice = $price;
        }
    }
}
