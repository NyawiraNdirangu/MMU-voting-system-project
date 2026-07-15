<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Election positions. scope_type/scope_value implement the
     * "Access Control" feature (Section 1.3): a student should only see
     * positions relevant to their faculty / year of study, plus
     * university-wide top leadership positions (scope_type = 'university').
     */
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('title');              // e.g. "Chairperson", "FOBE Representative"
            $table->enum('scope_type', ['university', 'faculty', 'year']);
            $table->string('scope_value')->nullable(); // e.g. 'FOBE' or '2' (year), null for university-wide
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->onDelete('cascade');
            $table->string('full_name');
            $table->string('manifesto')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('positions');
    }
};
