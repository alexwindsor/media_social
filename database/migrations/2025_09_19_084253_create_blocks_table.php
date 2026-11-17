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
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('blocked_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'blocked_user_id'], 'blocks_user_id_blocked_user_id_unique');
        });

        DB::statement("
            ALTER TABLE blocks 
            ADD COLUMN user_min INT GENERATED ALWAYS AS (LEAST(user_id, blocked_user_id)) STORED,
            ADD COLUMN user_max INT GENERATED ALWAYS AS (GREATEST(user_id, blocked_user_id)) STORED,
            ADD UNIQUE KEY unique_block_pair (user_min, user_max),
            ADD CONSTRAINT chk_blocks_no_self_block CHECK (user_id <> blocked_user_id)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
