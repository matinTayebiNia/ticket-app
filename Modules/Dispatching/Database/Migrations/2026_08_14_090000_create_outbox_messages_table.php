<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();

            // Caller-supplied, opaque to this module (e.g. "ticket:42"). The
            // unique index is what guarantees a duplicate hand-off never
            // produces two messages.
            $table->string('idempotency_key')->unique();

            $table->string('target');
            $table->json('payload');
            $table->string('status')->default(OutboxMessageStatus::Pending->value);
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->text('last_error')->nullable();

            // Tracing/debugging only — never branched on inside this module.
            $table->string('reference_type')->nullable();
            $table->string('reference_id')->nullable();

            $table->timestamps();

            // The entire scheduler query: where status = 'pending' and
            // next_attempt_at <= now().
            $table->index(['status', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
    }
};
