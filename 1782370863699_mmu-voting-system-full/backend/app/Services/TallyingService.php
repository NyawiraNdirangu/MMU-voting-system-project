<?php

namespace App\Services;

use App\Models\Ballot;
use App\Models\Position;
use Carbon\Carbon;

/**
 * Implements the "Automated Vote Tallying Engine" (Section 1.9): a
 * backend routine that counts encrypted ballots the instant voting
 * closes at 18:00 hrs, producing results within minutes.
 *
 * Each ballot's encrypted_choice is decrypted only in-memory, for the
 * single purpose of incrementing a counter — decrypted values are never
 * written back to any table, preserving the secrecy guarantee described
 * in Section 1.3 even at tally time.
 */
class TallyingService
{
    public function __construct(private BallotEncryptionService $encryption) {}

    public function pollsAreClosed(?Carbon $now = null): bool
    {
        $now ??= now();
        return $now->hour >= 18; // election closes 18:00 hrs, per Abstract / Section 1.9
    }

    /**
     * Tally all ballots for a given position.
     * Returns ['candidate_id' => vote_count, ...] plus total votes cast.
     */
    public function tallyPosition(Position $position): array
    {
        $ballots = Ballot::where('position_id', $position->id)->get();

        $counts = $position->candidates->mapWithKeys(fn ($c) => [$c->id => 0])->toArray();

        foreach ($ballots as $ballot) {
            try {
                $candidateId = $this->encryption->decryptChoice($ballot->encrypted_choice);
                if (array_key_exists($candidateId, $counts)) {
                    $counts[$candidateId]++;
                }
            } catch (\Throwable $e) {
                // Corrupted/tampered ballot: skip and let it surface in
                // an integrity report rather than crash the whole tally.
                continue;
            }
        }

        return [
            'position' => $position->title,
            'total_votes' => $ballots->count(),
            'results' => $counts,
        ];
    }

    public function tallyAll()
    {
        return Position::where('is_active', true)->get()->map(fn ($p) => $this->tallyPosition($p));
    }
}
