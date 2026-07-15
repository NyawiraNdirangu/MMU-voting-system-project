<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ballots store ENCRYPTED candidate choices (Section 1.3 "Ballot
     * Cryptography" / Section 1.9 "Vote Encryption"). The student_id is
     * recorded only to prevent double voting at the database-constraint
     * level (unique student_id + position_id) — it is never joined back
     * to the decrypted choice in any reporting view, preserving secrecy
     * of the ballot.
     *
     * The receipt_code is what is returned to the voter and is the only
     * thing they can use later to verify their vote was recorded
     * (Section 2.4.4 Voter-Verifiable Audit Trails).
     */
    public function up(): void
    {
        Schema::create('ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('position_id')->constrained()->onDelete('cascade');
            $table->text('encrypted_choice');        // AES-256-CBC ciphertext of candidate_id
            $table->string('receipt_code')->unique(); // shown to voter, also stored in audit log
            $table->timestamp('cast_at');             // server-side timestamp, per Section 1.9 Vote Encryption
            $table->timestamps();

            $table->unique(['student_id', 'position_id']); // hard DB-level guarantee against double voting
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_code')->unique(); // matches ballots.receipt_code, looked up by voter
            $table->foreignId('position_id')->constrained();
            $table->timestamp('recorded_at');
            $table->boolean('is_valid')->default(true); // append-only: invalidated entries are flagged, never deleted
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ballots');
    }
};
