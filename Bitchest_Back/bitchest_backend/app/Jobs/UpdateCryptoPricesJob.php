<?php

namespace App\Jobs;

use App\Models\Cryptocurrency;
use App\Models\CryptoPriceHistory;
use Database\Seeders\CotationGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class UpdateCryptoPricesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $today = Carbon::today();
        $cryptocurrencies = Cryptocurrency::where('in_stock', true)->get();

        foreach ($cryptocurrencies as $crypto) {
            // Vérifier si une entrée existe déjà pour aujourd'hui
            $existing = CryptoPriceHistory::where('cryptocurrency_id', $crypto->id)
                ->whereDate('date', $today)
                ->first();

            $price = max(0.00000001, $crypto->current_price);

            if ($existing) {
                // Mettre à jour l'entrée existante avec le prix actuel
                $existing->update([
                    'price' => $price,
                ]);
            } else {
                // Créer l'entrée pour aujourd'hui
                CryptoPriceHistory::create([
                    'cryptocurrency_id' => $crypto->id,
                    'date' => $today,
                    'price' => round($price, 8),
                ]);
            }

            // Récupérer le prix d'hier pour calculer change24h
            $yesterday = CryptoPriceHistory::where('cryptocurrency_id', $crypto->id)
                ->whereDate('date', $today->copy()->subDay())
                ->first();

            // Mettre à jour le prix actuel de la crypto
            $crypto->update([
                'current_price' => $price,
                'change24h' => $yesterday ? (($price - $yesterday->price) / $yesterday->price) * 100 : 0,
            ]);
        }
    }
}
