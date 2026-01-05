<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'crypto_wallet_id',
        'type',
        'quantity',
        'price',
        'date'
    ];

    protected $casts = [
        'quantity' => 'float',
        'price'    => 'float',
        'date'     => 'datetime',
    ];

    public function cryptoWallet(): BelongsTo
    {
        return $this->belongsTo(CryptoWallet::class);
    }
}