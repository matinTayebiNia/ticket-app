<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Ticketing\Domain\Enums\TicketStatus;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Human-readable reference ("TCK-2026-0042"), not the workflow pointer.
            // Filled right after insert (see Ticket::booted()) since it's derived
            // from the auto-increment id — briefly nullable at the DB level only.
            $table->string('tracking_code')->nullable()->unique();

            $table->string('title');
            $table->text('description');
            $table->string('status')->default(TicketStatus::Pending->value);

            // Projection of ticket_logs: the step order awaiting action. Reconstructible
            // at any time via `ticketing:rebuild-projections` — see Modules/Ticketing/Console.
            $table->unsignedInteger('current_step_order')->default(1);

            // Denormalised so list views need no join; the reason text still lives in the log.
            $table->foreignId('rejected_at_step_id')->nullable()->constrained('approval_steps')->nullOnDelete();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'current_step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
