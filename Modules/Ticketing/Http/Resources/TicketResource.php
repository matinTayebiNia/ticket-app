<?php

declare(strict_types=1);

namespace Modules\Ticketing\Http\Resources;

use App\Http\Resources\Api\V1\MediaFile\MediaFileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ticketing\Models\Ticket;

/**
 * @mixin Ticket
 */
final class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentStep = $this->whenLoaded('currentStep');

        return [
            'id' => $this->id,
            'tracking_code' => $this->tracking_code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            // status.label() + currentStep.name — the presentation layer
            // composes the informative label, the database stays a plain enum.
            'display_status' => $this->displayStatus(),
            'current_step_order' => $this->current_step_order,
            'rejected_at_step_name' => $this->whenLoaded(
                'rejectedAtStep',
                fn () => $this->rejectedAtStep?->name,
            ),
            // Metadata (name/mime/size) comes from the media service's own
            // resource; the actual download stays behind our own endpoint
            // because MediaFileController::download() only checks *media*
            // ownership, not "can this user read the parent ticket" — the
            // authorisation this project's spec actually requires.
            'attachment' => $this->whenLoaded('mediaFiles', function () {
                $mediaFile = $this->getSingleMediaFile(Ticket::ATTACHMENT_COLLECTION);

                return $mediaFile !== null ? MediaFileResource::make($mediaFile) : null;
            }),
            'attachment_download_url' => route('api.tickets.attachment', $this->id),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'logs' => TicketLogResource::collection($this->whenLoaded('logs')),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    private function displayStatus(): string
    {
        $stepName = $this->relationLoaded('currentStep') ? $this->currentStep?->name : null;

        return $stepName !== null
            ? "{$this->status->label()} — {$stepName}"
            : $this->status->label();
    }
}
