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
        Schema::table('refresh_attempts', function (Blueprint $table) {
            // How long the job waited in the queue before a worker took it, in milliseconds.
            $table->unsignedInteger('waited_ms')->nullable()->after('attempt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refresh_attempts', function (Blueprint $table) {
            $table->dropColumn('waited_ms');
        });
    }
};
