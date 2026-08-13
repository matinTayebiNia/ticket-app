<?php

namespace App\Contracts;

use App\Models\MediaFile;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

interface OwnsMediaFiles
{
    public function saveMediaFile(UploadedFile $file, ?string $disk = null): MediaFile;

    public function deleteMediaFile(MediaFile $mediaFile): bool;

    public function ownedMediaFiles(): MorphMany;
}
