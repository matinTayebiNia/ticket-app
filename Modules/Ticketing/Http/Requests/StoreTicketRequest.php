<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Requests;

use App\Rules\MediaFileUuid;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Ticketing\Application\DTOs\CreateTicketData;
use Modules\Ticketing\Models\Ticket;

final class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    /**
     * The attachment is uploaded beforehand via the media service's own
     * endpoint (POST /api/v1/media-files); only its uuid travels here.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'attachment_uuid' => ['required', 'string', 'uuid', new MediaFileUuid($this->user())],
        ];
    }

    public function toDto(): CreateTicketData
    {
        return new CreateTicketData(
            title: $this->validated('title'),
            description: $this->validated('description'),
            attachmentUuid: $this->validated('attachment_uuid'),
        );
    }
}
