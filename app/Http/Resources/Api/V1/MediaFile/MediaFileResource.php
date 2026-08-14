<?php

namespace App\Http\Resources\Api\V1\MediaFile;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaFileResource extends JsonResource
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
        $mediaFile = $this->resource;

        return [
            'name' => $mediaFile->name,
            'mime_type' => $mediaFile->mime_type,
            'uuid' => $mediaFile->uuid,
            'size' => $mediaFile->size,
            'order' => $mediaFile->order,
            'src' => $mediaFile->preview_link,
            'download_url' => $mediaFile->download_link,
            'is_external' => config('filesystems.disks.'.$mediaFile->disk.'.driver') !== 'local',
        ];
    }
}
