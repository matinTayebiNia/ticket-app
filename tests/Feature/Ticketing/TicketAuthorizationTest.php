<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class TicketAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_read_another_users_ticket(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertForbidden();
    }

    /**
     * There is no ticket-scoped download endpoint: the media service issues
     * a short-lived signed link (MediaFileController::download, IP+user-agent
     * bound, no session required) and authorisation happens at the point
     * this link is exposed — inside the ticket API response, gated by
     * TicketPolicy::view(). An intruder who can't read the ticket never sees
     * the link to begin with, so this proves the link the owner *does* get
     * actually resolves.
     */
    public function test_the_owner_receives_a_working_signed_link_for_their_attachment(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
        $mediaFile = $owner->saveMediaFile(UploadedFile::fake()->create('evidence.pdf', 50, 'application/pdf'));
        $ticket->addOrReplaceMediaFile($mediaFile->uuid, Ticket::ATTACHMENT_COLLECTION);

        $response = $this->actingAs($owner)->getJson("/api/v1/tickets/{$ticket->id}");
        $signedUrl = $response->json('data.attachment.src');

        $this->assertNotNull($signedUrl);
        $this->get($signedUrl)->assertOk();
    }

    public function test_an_admin_can_read_any_ticket(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->adminLevel1()->create();
        $ticket = Ticket::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($admin)
            ->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertOk();
    }

    public function test_a_guest_gets_401_not_a_redirect_on_the_json_api(): void
    {
        $ticket = Ticket::factory()->create();

        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertUnauthorized();
    }
}
