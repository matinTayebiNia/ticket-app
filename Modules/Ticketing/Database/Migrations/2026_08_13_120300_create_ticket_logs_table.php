<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail. No updates, no soft deletes, ever.
     */
    public function up(): void
    {
        Schema::create('ticket_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('action');

            // Nullable: dispatch_* actions are system-initiated, no human actor.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // Snapshot, not a join — a later role change must not rewrite old timelines.
            $table->string('actor_role')->nullable();

            $table->foreignId('approval_step_id')->nullable()->constrained('approval_steps')->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->text('reason')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('occurred_at');

            // "{ticket_id}:{approval_step_id}" for approved rows, null otherwise. MySQL/SQLite
            // allow multiple nulls in a unique index — a database-level guard against double
            // approval of the same step, without partial-index support.
            $table->string('approval_dedup_key')->nullable()->unique();

            $table->timestamps();

            $table->unique(['ticket_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_logs');
    }
};
