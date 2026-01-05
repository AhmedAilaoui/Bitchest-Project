<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientRequest extends Model
{
    protected $fillable = ['user_id', 'email', 'is_approved', 'is_rejected'];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_rejected' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}