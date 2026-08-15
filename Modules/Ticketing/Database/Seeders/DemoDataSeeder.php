<?php

declare(strict_types=1);

namespace Modules\Ticketing\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;
use Modules\Dispatching\Models\OutboxAttempt;
use Modules\Dispatching\Models\OutboxMessage;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Models\TicketLog;

/**
 * Seeds one demo end user and a ticket in every TicketStatus — including a
 * DispatchFailed one with prior outbox_attempts rows — so the retry
 * mechanism, the approval timeline, and every UI state are visible in a
 * fresh install without waiting an hour or manually walking a ticket
 * through the chain (CLAUDE.md §18.5).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrNew(['email' => 'user@example.test']);
        $user->forceFill([
            'name' => 'Demo User',
            'password' => $user->password ?? Hash::make('password'),
            'email_verified_at' => now(),
            'role' => UserRole::User,
        ])->save();

        $level1 = User::query()->where('email', 'level1@example.test')->firstOrFail();
        $level2 = User::query()->where('email', 'level2@example.test')->firstOrFail();
        $step1 = ApprovalStep::query()->where('order', 1)->firstOrFail();
        $step2 = ApprovalStep::query()->where('order', 2)->firstOrFail();

        $this->pendingAtFirstStep($user);
        $this->pendingAtSecondStep($user, $step1, $level1);
        $this->rejectedAtFirstStep($user, $step1, $level1);
        $this->dispatching($user, $step1, $step2, $level1, $level2);
        $this->dispatched($user, $step1, $step2, $level1, $level2);
        $this->dispatchFailed($user, $step1, $step2, $level1, $level2);
    }

    private function pendingAtFirstStep(User $user): void
    {
        $ticket = Ticket::factory()->for($user)->pending()->create([
            'title' => 'Printer offline on the 3rd floor',
            'description' => 'The network printer near the east stairwell has been offline since this morning.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
    }

    private function pendingAtSecondStep(User $user, ApprovalStep $step1, User $level1): void
    {
        $ticket = Ticket::factory()->for($user)->awaitingStep(2)->create([
            'title' => 'Request for a second monitor',
            'description' => 'Requesting a second monitor for the design workstation to speed up review work.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
        $this->log($ticket, TicketLogAction::Approved, $level1, UserRole::AdminLevel1, $step1, TicketStatus::Pending, TicketStatus::Pending, dedupStepId: $step1->id);
    }

    private function rejectedAtFirstStep(User $user, ApprovalStep $step1, User $level1): void
    {
        $ticket = Ticket::factory()->for($user)->rejected($step1)->create([
            'title' => 'Reimbursement for a personal laptop bag',
            'description' => 'Requesting reimbursement for a laptop bag purchased for daily commuting.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
        $this->log($ticket, TicketLogAction::Rejected, $level1, UserRole::AdminLevel1, $step1, TicketStatus::Pending, TicketStatus::Rejected, reason: 'Personal equipment is not covered by the reimbursement policy.');
    }

    private function dispatching(User $user, ApprovalStep $step1, ApprovalStep $step2, User $level1, User $level2): void
    {
        $ticket = Ticket::factory()->for($user)->dispatching()->create([
            'title' => 'New badge access for the server room',
            'description' => 'Requesting badge access to the server room for scheduled maintenance work.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
        $this->log($ticket, TicketLogAction::Approved, $level1, UserRole::AdminLevel1, $step1, TicketStatus::Pending, TicketStatus::Pending, dedupStepId: $step1->id);
        $this->log($ticket, TicketLogAction::Approved, $level2, UserRole::AdminLevel2, $step2, TicketStatus::Pending, TicketStatus::Dispatching, dedupStepId: $step2->id);

        OutboxMessage::factory()->create([
            'idempotency_key' => "ticket:{$ticket->id}",
            'target' => (string) config('dispatching.mock_service_url'),
            'payload' => ['ticket_id' => $ticket->id, 'tracking_code' => $ticket->tracking_code, 'title' => $ticket->title],
            'status' => OutboxMessageStatus::Pending,
            'attempt_count' => 0,
            'next_attempt_at' => now(),
            'reference_type' => 'ticket',
            'reference_id' => (string) $ticket->id,
        ]);
    }

    private function dispatched(User $user, ApprovalStep $step1, ApprovalStep $step2, User $level1, User $level2): void
    {
        $ticket = Ticket::factory()->for($user)->dispatched()->create([
            'title' => 'Replace a broken keyboard',
            'description' => 'The keyboard at the front-desk workstation has several unresponsive keys.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
        $this->log($ticket, TicketLogAction::Approved, $level1, UserRole::AdminLevel1, $step1, TicketStatus::Pending, TicketStatus::Pending, dedupStepId: $step1->id);
        $this->log($ticket, TicketLogAction::Approved, $level2, UserRole::AdminLevel2, $step2, TicketStatus::Pending, TicketStatus::Dispatching, dedupStepId: $step2->id);

        $message = OutboxMessage::factory()->create([
            'idempotency_key' => "ticket:{$ticket->id}",
            'target' => (string) config('dispatching.mock_service_url'),
            'payload' => ['ticket_id' => $ticket->id, 'tracking_code' => $ticket->tracking_code, 'title' => $ticket->title],
            'status' => OutboxMessageStatus::Delivered,
            'attempt_count' => 1,
            'next_attempt_at' => null,
            'reference_type' => 'ticket',
            'reference_id' => (string) $ticket->id,
        ]);

        OutboxAttempt::query()->create([
            'outbox_message_id' => $message->id,
            'attempt_number' => 1,
            'status_code' => 200,
            'response_body' => '{"status":"ok"}',
            'duration_ms' => 118,
            'error_message' => null,
            'attempted_at' => now()->subMinutes(10),
        ]);
    }

    private function dispatchFailed(User $user, ApprovalStep $step1, ApprovalStep $step2, User $level1, User $level2): void
    {
        $ticket = Ticket::factory()->for($user)->dispatchFailed()->create([
            'title' => 'Software license renewal',
            'description' => 'Annual renewal for the design team\'s illustration software licenses.',
        ]);

        $this->attachSampleFile($user, $ticket);
        $this->log($ticket, TicketLogAction::Created, $user, UserRole::User, null, null, TicketStatus::Pending);
        $this->log($ticket, TicketLogAction::Approved, $level1, UserRole::AdminLevel1, $step1, TicketStatus::Pending, TicketStatus::Pending, dedupStepId: $step1->id);
        $this->log($ticket, TicketLogAction::Approved, $level2, UserRole::AdminLevel2, $step2, TicketStatus::Pending, TicketStatus::Dispatching, dedupStepId: $step2->id);

        $message = OutboxMessage::factory()->create([
            'idempotency_key' => "ticket:{$ticket->id}",
            'target' => (string) config('dispatching.mock_service_url'),
            'payload' => ['ticket_id' => $ticket->id, 'tracking_code' => $ticket->tracking_code, 'title' => $ticket->title],
            'status' => OutboxMessageStatus::Pending,
            'attempt_count' => 2,
            'next_attempt_at' => now()->addHour(),
            'last_error' => 'HTTP 500',
            'reference_type' => 'ticket',
            'reference_id' => (string) $ticket->id,
        ]);

        foreach ([1, 2] as $attemptNumber) {
            OutboxAttempt::query()->create([
                'outbox_message_id' => $message->id,
                'attempt_number' => $attemptNumber,
                'status_code' => 500,
                'response_body' => '{"status":"error"}',
                'duration_ms' => 94,
                'error_message' => 'HTTP 500',
                'attempted_at' => now()->subHours(3 - $attemptNumber),
            ]);
        }
    }

    private function attachSampleFile(User $owner, Ticket $ticket): void
    {
        $file = new UploadedFile(
            base_path('Modules/Ticketing/Database/Fixtures/sample.pdf'),
            'attachment.pdf',
            'application/pdf',
            null,
            true,
        );

        $mediaFile = $owner->saveMediaFile($file);
        $ticket->addOrReplaceMediaFile($mediaFile->uuid, Ticket::ATTACHMENT_COLLECTION);
    }

    private function log(
        Ticket $ticket,
        TicketLogAction $action,
        User $actor,
        UserRole $actorRole,
        ?ApprovalStep $step,
        ?TicketStatus $from,
        ?TicketStatus $to,
        ?string $reason = null,
        ?int $dedupStepId = null,
    ): void {
        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'sequence' => TicketLog::nextSequenceFor($ticket->id),
            'action' => $action,
            'actor_id' => $actor->id,
            'actor_role' => $actorRole,
            'approval_step_id' => $step?->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'occurred_at' => now(),
            'approval_dedup_key' => $dedupStepId !== null ? "{$ticket->id}:{$dedupStepId}" : null,
        ]);
    }
}
