<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'receipt_code', 'position_id', 'recorded_at', 'is_valid',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'is_valid' => 'boolean',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
