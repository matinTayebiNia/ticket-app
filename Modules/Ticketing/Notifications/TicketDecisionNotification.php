<?php

declare(strict_types=1);

namespace Modules\Ticketing\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Ticketing\Models\Ticket;

final class TicketDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Ticket $ticket,
        private readonly bool $approved,
        private readonly ?string $reason = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Ticket {$this->ticket->tracking_code}: ".($this->approved ? 'Approved' : 'Rejected'))
            ->line("Your ticket \"{$this->ticket->title}\" ({$this->ticket->tracking_code}) has been ".
                ($this->approved ? 'fully approved and is now being dispatched.' : 'rejected.'));

        if (! $this->approved && $this->reason !== null) {
            $message->line("Reason: {$this->reason}");
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'tracking_code' => $this->ticket->tracking_code,
            'approved' => $this->approved,
            'reason' => $this->reason,
        ];
    }
}
