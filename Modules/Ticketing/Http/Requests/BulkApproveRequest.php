<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BulkApproveRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Per-ticket eligibility is enforced by BulkApproveTicketsAction
        // (reusing ApproveTicketAction's own check) — any authenticated
        // admin may submit the batch; ineligible tickets are skipped.
        return $this->user()->role->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<int>
     */
    public function ticketIds(): array
    {
        return $this->validated('ticket_ids');
    }
}
