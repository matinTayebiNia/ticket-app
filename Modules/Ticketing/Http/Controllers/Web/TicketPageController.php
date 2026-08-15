<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

/**
 * Blade provides the shell/mount point only — no ticket data is rendered
 * server-side here. The mounted Vue app fetches everything via the
 * internal JSON API (CLAUDE.md §2.5).
 */
final class TicketPageController extends Controller
{
    public function index(): View
    {
        return view('tickets.index');
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', Ticket::class), 403);

        return view('tickets.create');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        abort_unless($request->user()->can('view', $ticket), 403);

        $isAdmin = $request->user()->role->isAdmin();

        return view('tickets.show', [
            'ticketId' => $ticket->id,
            'backHref' => $isAdmin ? '/admin/tickets' : '/tickets',
            'backLabel' => $isAdmin ? 'صف من' : 'تیکت‌های من',
        ]);
    }

    public function adminIndex(Request $request): View
    {
        $stepName = ApprovalStep::query()->where('required_role', $request->user()->role)->value('name') ?? '';

        return view('admin.tickets.index', ['stepName' => $stepName]);
    }
}
