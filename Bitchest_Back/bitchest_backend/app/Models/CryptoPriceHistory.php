<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoPriceHistory extends Model
{
    use HasFactory;

    protected $table = 'price_histories';
    
    public $timestamps = false;

    protected $fillable = [
        'cryptocurrency_id',
        'date',
        'price',
    ];

    protected $casts = [
        'date' => 'date',
        'price' => 'float',
    ];

    /**
     * Relation avec Cryptocurrency
     */
    public function cryptocurrency(): BelongsTo
    {
        return $this->belongsTo(Cryptocurrency::class);
    }

    /**
     * Scope pour filtrer par date
     */
    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope pour les X derniers jours
     */
    public function scopeLastDays($query, int $days)
    {
        return $query->where('date', '>=', now()->subDays($days)->startOfDay())
                     ->orderBy('date', 'asc');
    }
}
