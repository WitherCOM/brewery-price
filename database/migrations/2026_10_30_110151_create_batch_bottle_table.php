<?php

use App\Models\Batch;
use App\Models\Bottle;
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
        Schema::create('batch_bottle', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuidFor(Batch::class, 'batch_id')->constrained()->cascadeOnDelete();
            $table->foreignUuidFor(Bottle::class, 'bottle_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('filled_quantity');
            $table->unsignedInteger('used_quantity')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batch_bottle');
    }
};
