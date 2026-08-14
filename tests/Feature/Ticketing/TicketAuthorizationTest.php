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

    public function test_a_user_cannot_download_another_users_attachment(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
        $mediaFile = $owner->saveMediaFile(UploadedFile::fake()->create('evidence.pdf', 50, 'application/pdf'));
        $ticket->addOrReplaceMediaFile($mediaFile->uuid, Ticket::ATTACHMENT_COLLECTION);

        $this->actingAs($intruder)
            ->get("/api/v1/tickets/{$ticket->id}/attachment")
            ->assertForbidden();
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
