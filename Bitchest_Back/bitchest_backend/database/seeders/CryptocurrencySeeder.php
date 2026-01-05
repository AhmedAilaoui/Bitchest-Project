<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Cryptocurrency;
use Database\Seeders\CotationGenerator;

class CryptocurrencySeeder extends Seeder
{
    /** 10 cryptos au lancement */
    private array $symbols = [
        ['name' => 'Bitcoin',       'symbol' => 'BTC', 'image' => '/public/img/bitcoin.png'],
        ['name' => 'Ethereum',      'symbol' => 'ETH', 'image' => '/public/img/ethereum.png'],
        ['name' => 'Ripple',        'symbol' => 'XRP', 'image' => '/public/img/ripple.png'],
        ['name' => 'Bitcoin Cash',  'symbol' => 'BCH', 'image' => '/public/img/bitcoincash.png/'],
        ['name' => 'Cardano',       'symbol' => 'ADA', 'image' => '/public/img/cardano.png'],
        ['name' => 'Litecoin',      'symbol' => 'LTC', 'image' => '/public/img/litecoin.png'],
        ['name' => 'NEM',           'symbol' => 'XEM', 'image' => '/public/img/nem.png'],
        ['name' => 'Stellar',       'symbol' => 'XLM', 'image' => '/public/img/stellar.png'],
        ['name' => 'Iota',          'symbol' => 'iota', 'image' => '/public/img/iota.png'],
        ['name' => 'Dash',          'symbol' => 'DASH', 'image' => '/public/img/dash.png'],   
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->symbols as $row) {
                // Générer les cotations avec les fonctions du générateur
                $initialPrice = CotationGenerator::getFirstCotation($row['name']);
                $change24h = CotationGenerator::getCotationFor($row['name']);

                Cryptocurrency::firstOrCreate(
                    ['symbol' => $row['symbol']],
                    [
                        'name'          => $row['name'],
                        'image'         => '/images/cryptos/' . $row['image'],
                        'current_price' => max($initialPrice, 0.01), // Min 0.01
                        'change24h'     => $change24h,
                        'market_cap'    => $initialPrice * 1_000_000 * mt_rand(1, 100),
                        'in_stock'      => true,
                    ]
                );
            }
        });
    }
}
