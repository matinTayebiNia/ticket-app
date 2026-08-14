<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MediaFile\MediaFileService;
use Illuminate\Http\Request;
use Modules\Ticketing\Models\Ticket;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TicketAttachmentController extends Controller
{
    public function __construct(
        private readonly MediaFileService $mediaFiles,
    ) {}

    /**
     * Never reachable by anyone who cannot read the parent ticket, and
     * never by guessing a filename — the route only ever takes a ticket id.
     */
    public function __invoke(Request $request, Ticket $ticket): StreamedResponse
    {
        abort_unless($request->user()->can('view', $ticket), 403);

        $mediaFile = $ticket->getSingleMediaFile(Ticket::ATTACHMENT_COLLECTION);
        abort_if($mediaFile === null, 404);

        return $this->mediaFiles->downloadFile($mediaFile);
    }
}
