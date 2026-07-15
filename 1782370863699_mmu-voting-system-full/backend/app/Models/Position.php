<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Position extends Model
{
    protected $fillable = ['title', 'scope_type', 'scope_value', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    /**
     * Implements Section 1.3 "Access Control": students should only see
     * positions relevant to their faculty and year of study, in addition
     * to all university-wide positions.
     */
    public static function visibleTo(Student $student)
    {
        return self::where('is_active', true)
            ->where(function ($q) use ($student) {
                $q->where('scope_type', 'university')
                  ->orWhere(function ($q2) use ($student) {
                      $q2->where('scope_type', 'faculty')->where('scope_value', $student->faculty);
                  })
                  ->orWhere(function ($q3) use ($student) {
                      $q3->where('scope_type', 'year')->where('scope_value', (string) $student->year_of_study);
                  });
            })
            ->with('candidates')
            ->get();
    }
}
