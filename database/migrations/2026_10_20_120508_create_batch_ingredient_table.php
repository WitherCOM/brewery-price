<?php

use App\Models\Ingredient;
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
        Schema::create('batch_ingredient', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuidFor(Ingredient::class, 'ingredient_id')->constrained()->restrictOnDelete();
            $table->foreignUuidFor(\App\Models\Batch::class, 'batch_id')->constrained()->cascadeOnDelete();
            $table->double('billed_quantity');
            $table->double('billed_unit_price');
            $table->json('brewfather_ingredient_refs')->default('[]');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_ingredient');
    }
};
