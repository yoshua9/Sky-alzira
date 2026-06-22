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
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units');
            $table->string('session_token');
            $table->enum('status', ['draft', 'locking', 'payment_pending', 'paid', 'contract_ready'])
                ->default('draft');
            $table->timestamp('terms_reviewed_at')->nullable();
            $table->timestamps();
        });

        // Completes the circular FK between units and deals (see units migration comment).
        Schema::table('units', function (Blueprint $table) {
            $table->foreign('current_deal_id')->references('id')->on('deals')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['current_deal_id']);
        });

        Schema::dropIfExists('deals');
    }
};
