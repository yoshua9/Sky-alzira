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
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_id')->unique();
            $table->unsignedSmallInteger('floor');
            $table->string('door');
            $table->decimal('area_m2', 6, 2);
            $table->json('features');
            $table->decimal('asking_price_eur', 10, 2);
            $table->boolean('includes_parking');
            $table->enum('status', ['available', 'locked', 'reserved_paid', 'contract_ready'])
                ->default('available');
            $table->timestamp('locked_until')->nullable();
            // FK constraint added in the deals migration, once the deals table exists
            // (units.current_deal_id -> deals.id is a circular dependency between these two tables).
            $table->unsignedBigInteger('current_deal_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
