<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One-Time Voting Codes (Section 1.3 / 1.9 Definition of Terms).
     * A code is generated per student before election day, delivered via
     * MMU email AND a printed slip, and is single-use: it is consumed
     * the moment a ballot is successfully submitted.
     */
    public function up(): void
    {
        Schema::create('voting_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained()->onDelete('cascade');
            $table->string('code_hash');     // bcrypt hash of the OTP, never store plaintext
            $table->boolean('is_used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at'); // expires at end of election window (18:00 hrs)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voting_codes');
    }
};
