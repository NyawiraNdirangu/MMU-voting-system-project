<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Candidate extends Model
{
    protected $fillable = ['position_id', 'full_name', 'manifesto', 'photo_path'];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
