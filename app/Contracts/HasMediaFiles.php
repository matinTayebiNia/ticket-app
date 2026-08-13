<?php

namespace App\Contracts;

use App\Enums\MediaFile\MediaFileCollectionTypes;
use App\Enums\MediaFile\MediaFileFakeTypes;
use App\Models\MediaFile;
use App\Services\MediaFile\MediaFileCollection;

interface HasMediaFiles
{
    /**
     * @return void
     *              for multi file collections
     */
    public function syncMediaFiles(array $uuids, string $collection): void;

    /**
     * @return void
     *              for single file collections
     */
    public function addOrReplaceMediaFile(string $uuid, string $collection): void;

    /**
     * @return void
     *              for emptying a collection
     */
    public function emptyMediaFileCollection(string $collection): void;

    /**
     * @return MediaFile[]
     */
    public function getMediaFiles(string $collection);

    public function getSingleMediaFile(string $collection): ?MediaFile;

    /**
     * @return void
     *              for registering media file collections
     */
    public function registerMediaFileCollections(): void;

    public function addFakeMediaFile(
        string             $collection,
        MediaFileFakeTypes $fileFakeTypes,
        OwnsMediaFiles     $owner,
        int                $count = 1,
    ): void;

    public function findMediaFileCollection(string $collection, ?MediaFileCollectionTypes $collectionType = null): MediaFileCollection;

    public function isMediaCollectionEmpty(string $collection): bool;
}
