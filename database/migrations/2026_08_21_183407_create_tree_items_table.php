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
        Schema::create('tree_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tree_id')
                ->constrained('trees')
                ->cascadeOnDelete();
            $table->foreignId('items_id')->nullable();
            $table->string('title', 256);
            $table->string('content', 1000)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tree_items');
    }
};
