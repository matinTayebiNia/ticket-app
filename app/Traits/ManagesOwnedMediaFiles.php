<?php

namespace App\Traits;

use App\Models\MediaFile;
use App\Services\MediaFile\MediaFileService;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

trait ManagesOwnedMediaFiles
{
    /**
     * @throws \Exception
     */
    public function saveMediaFile(UploadedFile $file, ?string $disk = null): MediaFile
    {
        $service = app(MediaFileService::class);
        if ($disk) {
            $service->disk($disk);
        }

        return $service
            ->forModel($this)
            ->saveFileAtomically($file);
    }

    public function deleteMediaFile(MediaFile $mediaFile): bool
    {
        return app(MediaFileService::class)
            ->forModel($this)
            ->deleteFileAtomically($mediaFile);
    }

    public function ownedMediaFiles(): MorphMany
    {
        return $this->morphMany(MediaFile::class, 'owner');
    }
}
