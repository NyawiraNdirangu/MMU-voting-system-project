<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    protected $fillable = [
        'reg_number', 'full_name', 'email', 'faculty', 'year_of_study', 'is_eligible',
    ];

    public function votingCode(): HasOne
    {
        return $this->hasOne(VotingCode::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    /**
     * Has this student already voted for a given position?
     * Enforced redundantly here (in addition to the DB unique constraint)
     * so the API can give a clean, friendly error before hitting the DB.
     */
    public function hasVotedFor(int $positionId): bool
    {
        return $this->ballots()->where('position_id', $positionId)->exists();
    }
}
