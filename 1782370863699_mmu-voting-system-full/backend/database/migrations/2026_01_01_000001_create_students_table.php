<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mirrors the "university student database" that, per the proposal
     * (Section 1.7 Assumptions), the MMU ICT department grants read-only
     * API access to for credential verification. In this implementation
     * we keep a local synced copy so authentication does not depend on
     * an external system being online during polling hours.
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('reg_number')->unique();      // e.g. BUS-242-077/2022
            $table->string('full_name');
            $table->string('email')->unique();            // official MMU email
            $table->enum('faculty', ['FOBE', 'FAMECO', 'FOSST', 'FOST', 'ENG', 'CIT']);
            $table->unsignedTinyInteger('year_of_study');  // 1-4, drives Access Control (Section 1.3)
            $table->boolean('is_eligible')->default(true); // e.g. excludes deferred/alumni
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
