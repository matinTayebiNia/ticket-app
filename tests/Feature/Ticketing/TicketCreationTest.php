<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class TicketCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uploads via the media service's own endpoint first and returns the
     * uuid it hands back — this project never accepts a raw file directly
     * on a ticketing endpoint.
     */
    private function uploadAttachment(User $user, ?UploadedFile $file = null): string
    {
        $file ??= UploadedFile::fake()->create('evidence.pdf', 100, 'application/pdf');
        $response = $this->actingAs($user)->postJson('/api/v1/media-files', ['file' => $file]);
        $response->assertCreated();

        return $response->json('data.uuid');
    }

    public function test_a_user_can_create_a_ticket_with_a_valid_pdf_attachment(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $uuid = $this->uploadAttachment($user);

        $response = $this->actingAs($user)->postJson('/api/v1/tickets', [
            'title' => 'Printer is on fire',
            'description' => 'Smoke coming out of the printer on the 3rd floor.',
            'attachment_uuid' => $uuid,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.title', 'Printer is on fire');
        $response->assertJsonPath('data.status', TicketStatus::Pending->value);
        $response->assertJsonPath('data.attachment.uuid', $uuid);
        $this->assertMatchesRegularExpression('/^TCK-\d{4}-\d{4}$/', $response->json('data.tracking_code'));

        $ticket = Ticket::first();
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertNotNull($ticket->getSingleMediaFile(Ticket::ATTACHMENT_COLLECTION));
    }

    public function test_creation_without_an_attachment_fails_validation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/tickets', [
            'title' => 'No file',
            'description' => 'Missing the mandatory attachment.',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('attachment_uuid');
        $this->assertSame(0, Ticket::count());
    }

    public function test_an_exe_renamed_to_pdf_is_rejected_at_upload_time(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/media-files', [
            'file' => UploadedFile::fake()->create('malware.pdf', 10)->mimeType('application/x-msdownload'),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('file');
    }

    public function test_a_random_uuid_that_was_never_uploaded_fails_ticket_creation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/tickets', [
            'title' => 'Forged uuid',
            'description' => 'Trying to reference a file that was never uploaded.',
            'attachment_uuid' => (string) Str::uuid(),
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('attachment_uuid');
    }

    public function test_a_user_cannot_attach_someone_elses_uploaded_file(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $uuid = $this->uploadAttachment($owner);

        $response = $this->actingAs($intruder)->postJson('/api/v1/tickets', [
            'title' => 'Stolen file',
            'description' => 'Trying to reuse another user\'s uploaded file.',
            'attachment_uuid' => $uuid,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('attachment_uuid');
    }

    public function test_a_guest_cannot_create_a_ticket(): void
    {
        $response = $this->postJson('/api/v1/tickets', [
            'title' => 'Anon',
            'description' => 'Should not work.',
        ]);

        $response->assertUnauthorized();
    }
}
