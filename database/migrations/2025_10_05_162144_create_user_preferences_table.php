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
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->tinyInteger('shouts_privacy_default')->default(0); // 0 = friends only (private), 1 = everyone (public)
            $table->tinyInteger('show_email')->default(0); // 0 = no, 1 = friends only, 2 = everyone
            $table->tinyInteger('show_profile')->default(1); // 0 = friends only, 1 = everyone
            $table->tinyInteger('show_friends')->default(1); // 0 = no, 1 = friends only, 2 = everyone
            $table->tinyInteger('show_followers')->default(1); // 0 = no, 1 = everyone
            $table->tinyInteger('show_following')->default(1); // 0 = no, 1 = everyone
            $table->tinyInteger('show_saves')->default(1); // 0 = no, 1 = everyone
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
