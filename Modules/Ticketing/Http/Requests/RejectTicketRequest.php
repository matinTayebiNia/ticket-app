<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Ticketing\Application\DTOs\ApprovalDecisionData;
use Modules\Ticketing\Models\Ticket;

final class RejectTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        return $this->user()->can('decide', $ticket);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    public function toDto(): ApprovalDecisionData
    {
        return new ApprovalDecisionData(reason: $this->validated('reason'));
    }
}
