<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = ['user_id', 'balance', 'currency', 'public_address', 'private_address'];

    /** owner */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** holdings */
    public function cryptoWallets(): HasMany
    {
        return $this->hasMany(CryptoWallet::class);
    }
}