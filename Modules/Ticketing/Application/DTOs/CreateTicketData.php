<?php

declare(strict_types=1);

namespace Modules\Ticketing\Application\DTOs;

/**
 * The attachment travels as a media-file uuid, not a raw upload: the file is
 * uploaded separately via the media service's own endpoint first (see
 * app/Http/Controllers/api/v1/MediaFile/MediaFileController::store), and its
 * uuid is what the ticket-creation payload carries.
 */
final readonly class CreateTicketData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $attachmentUuid,
    ) {}
}
