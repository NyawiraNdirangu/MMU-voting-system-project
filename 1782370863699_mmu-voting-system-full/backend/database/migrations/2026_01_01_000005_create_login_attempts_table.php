<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logs IP address, device type and timestamp of every login attempt
     * to detect and flag suspicious activity, exactly as described in
     * Section 2.4.2 "Implementing Multi-Factor Authentication".
     */
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('reg_number');
            $table->string('ip_address');
            $table->string('device_type')->nullable(); // parsed from User-Agent
            $table->boolean('was_successful');
            $table->string('failure_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
