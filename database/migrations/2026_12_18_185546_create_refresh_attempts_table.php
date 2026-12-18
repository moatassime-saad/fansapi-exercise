<?php

use App\Enums\RefreshOutcome;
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
        Schema::create('refresh_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->index()->constrained();
            $table->string('job_id')->nullable();
            $table->unsignedSmallInteger('attempt');
            $table->enum('outcome', RefreshOutcome::cases());
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedBigInteger('revision')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refresh_attempts');
    }
};
