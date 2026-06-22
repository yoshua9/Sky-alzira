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
        Schema::create('copilot_sessions', function (Blueprint $table) {
            $table->id();
            // One row per browser session (X-Session-Token) — the full Anthropic
            // message history, replayed on every turn since the Messages API
            // itself is stateless (no server-side conversation memory on their end).
            $table->string('session_token')->unique();
            $table->json('messages');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('copilot_sessions');
    }
};
