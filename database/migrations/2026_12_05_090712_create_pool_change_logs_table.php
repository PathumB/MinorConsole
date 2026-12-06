<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail. Foreign keys are nullable + nullOnDelete so the
     * history survives when a miner or user is deleted; name snapshots keep it readable.
     */
    public function up(): void
    {
        Schema::create('pool_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('miner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('miner_name', 100);
            $table->string('old_pool_url', 255);
            $table->string('new_pool_url', 255);
            $table->string('ip_address', 45);
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['miner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pool_change_logs');
    }
};
