<?php

namespace App\Http\Resources\Api\V1\MediaFile;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TemporaryUploadUrlResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /**
         * @var MediaFile $mediaFile
         */
        [$mediaFile, $url] = $this->resource;

        return [
            'name' => $mediaFile->name,
            'uuid' => $mediaFile->uuid,
            'upload_url' => $url,
        ];
    }
}
