<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('deal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
            $table->enum('type', ['contract_draft', 'contract_final', 'receipt']);
            $table->text('content');
            $table->timestamp('created_at')->useCurrent();
        });

        // contract_draft is an explicitly repeatable preview (docs/spec.md), so a plain
        // unique(deal_id, type) would break it. contract_final and receipt are one-shot
        // events (the final contract IS the signing event), so each is capped at one row
        // per deal via a partial unique index instead of a blanket constraint.
        DB::statement(
            'CREATE UNIQUE INDEX deal_documents_one_contract_final_per_deal ON deal_documents (deal_id) WHERE type = \'contract_final\''
        );
        DB::statement(
            'CREATE UNIQUE INDEX deal_documents_one_receipt_per_deal ON deal_documents (deal_id) WHERE type = \'receipt\''
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deal_documents');
    }
};
