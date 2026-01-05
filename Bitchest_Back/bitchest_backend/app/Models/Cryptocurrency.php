<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cryptocurrency extends Model
{
    protected $fillable = [
        'name',
        'symbol',
        'image',
        'current_price',
        'change24h',
        'market_cap',
        'in_stock'
    ];

    protected $casts = [
        'current_price' => 'float',
        'change24h'     => 'float',
        'market_cap'    => 'float',
        'in_stock'      => 'boolean',
    ];

    public function cryptoWallets(): HasMany
    {
        return $this->hasMany(CryptoWallet::class);
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(CryptoPriceHistory::class);
    }
}