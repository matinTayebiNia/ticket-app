<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Full history — every attempt, successful or failed. outbox_messages
     * holds current state; this table holds the "should I retry?" answer's
     * supporting evidence, never the answer itself (see CLAUDE.md §6.3).
     */
    public function up(): void
    {
        Schema::create('outbox_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outbox_message_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->text('response_body')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('attempted_at');
            $table->timestamps();

            $table->unique(['outbox_message_id', 'attempt_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_attempts');
    }
};
