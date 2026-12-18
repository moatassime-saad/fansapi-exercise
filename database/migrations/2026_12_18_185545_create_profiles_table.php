<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->index()->constrained();
            $table->string('username')->unique();
            $table->string('name')->nullable();

            // Last valid data. Only a valid response changes these.
            $table->unsignedBigInteger('likes')->nullable();
            $table->unsignedBigInteger('revision')->nullable();
            $table->json('data')->nullable();

            // Last attempt, last success and last failure, kept apart.
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            $table->text('last_error')->nullable();

            // Scheduling: when it is due, and if a job is already queued.
            $table->timestamp('next_refresh_at')->nullable()->index();
            $table->timestamp('locked_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
