<?php

namespace App\Traits;

use App\Contracts\OwnsMediaFiles;
use App\Enums\MediaFile\MediaFileCollectionTypes;
use App\Enums\MediaFile\MediaFileFakeTypes;
use App\Models\MediaFile;
use App\Models\Scopes\WithMediaFiles;
use App\Services\MediaFile\MediaFileCollection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;

trait InteractsWithMediaFiles
{
    /**
     * @var MediaFileCollection[]
     */
    public array $mediaFileCollections = [];

    public static function bootInteractsWithMediaFiles(): void
    {
        //        static::addGlobalScope(WithMediaFiles::class);
    }

    public function initializeInteractsWithMediaFiles(): void
    {
        $this->initMediaFileCollectionRegistrar();
    }

    public function addOrReplaceMediaFile(?string $uuid, string $collection): void
    {

        $mediaCollection = $this->findMediaFileCollection(
            collection: $collection,
            collectionType: MediaFileCollectionTypes::HAS_ONE
        );

        if (empty($uuid) || ! $this->isMediaCollectionEmpty($mediaCollection->collectionName)) {
            $this->emptyMediaFileCollection($collection);
            if (empty($uuid)) {
                return;
            }
        }

        MediaFile::query()
            ->whereUuid($uuid)
            ->attachMedia($this, $mediaCollection);

    }

    public function syncMediaFiles(?array $uuids, string $collection): void
    {

        $mediaCollection = $this->findMediaFileCollection(
            collection: $collection,
            collectionType: MediaFileCollectionTypes::HAS_MANY
        );

        if (empty($uuids)) {
            $this->emptyMediaFileCollection($collection);

            return;
        }

        $attachedMediaFileUuids = $this->mediaFiles()
            ->whereCollection($mediaCollection->collectionName)
            ->pluck('uuid');

        $addedUuids = collect($uuids)
            ->except($attachedMediaFileUuids)
            ->toArray();

        $deleted = $attachedMediaFileUuids
            ->except($uuids)
            ->toArray();

        MediaFile::query()
            ->whereIn('uuid', $deleted)
            ->detachMedia();

        MediaFile::query()
            ->whereIn('uuid', $addedUuids)
            ->attachMedia($this, $mediaCollection);
    }

    public function addMediaFileCollection(string $collectionName): MediaFileCollection
    {
        $mediaCollection = app(MediaFileCollection::class)
            ->setCollectionName($collectionName);

        $this->mediaFileCollections[] = $mediaCollection;

        return $mediaCollection;
    }

    public function mediaFiles(): MorphMany
    {
        return $this->morphMany(MediaFile::class, 'model');
    }

    public function emptyMediaFileCollection(string $collection): void
    {

        $mediaCollection = $this->findMediaFileCollection($collection);

        $this->mediafiles()
            ->whereCollection($mediaCollection->collectionName)
            ->detachMedia();
    }

    // TODO :query optimizations
    public function getMediaFiles(string $collection)
    {

        $mediaCollection = $this->findMediaFileCollection(
            collection: $collection,
            collectionType: MediaFileCollectionTypes::HAS_MANY
        );

        return $this->mediaFiles
            ->where('collection_name', $mediaCollection->collectionName);
    }

    public function getSingleMediaFile(string $collection): ?MediaFile
    {

        $mediaCollection = $this->findMediaFileCollection(
            collection: $collection,
            collectionType: MediaFileCollectionTypes::HAS_ONE
        );

        return $this->mediaFiles
            ->where('collection_name', $mediaCollection->collectionName)
            ->first();
    }

    public function findMediaFileCollection(string $collection, ?MediaFileCollectionTypes $collectionType = null): MediaFileCollection
    {
        /**
         * @var MediaFileCollection $mediaCollection
         */
        return collect($this->mediaFileCollections)->firstOrFail(
            function (MediaFileCollection $mediaCollection) use ($collection, $collectionType) {
                return $collection === $mediaCollection->collectionName &&
                    (! $collectionType || $collectionType === $mediaCollection->collectionType);
            }
        );
    }

    private function initMediaFileCollectionRegistrar(): void
    {
        if (count($this->mediaFileCollections) !== 0) {
            return;
        }

        $this->registerMediaFileCollections();
    }

    /**
     * @throws \Exception
     */
    public function addFakeMediaFile(
        string $collection,
        MediaFileFakeTypes $fileFakeTypes,
        OwnsMediaFiles $owner,
        int $count = 1,
    ): void {

        $mediaCollection = $this->findMediaFileCollection(collection: $collection);

        if ($count > 1 && $mediaCollection->acceptsSingleFile()) {
            return;
        }

        if ($count <= 0) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $filePath = collect(config('custom.media-files.default-fakes.'.$fileFakeTypes->value))->random();
            $file = file_get_contents($filePath);

            $mediaFile = $owner->saveMediaFile(
                UploadedFile::fake()->createWithContent((fake()->userName()).'.'.$fileFakeTypes->value, $file)
            );

            $mediaFile->update([
                'model_id' => $this->id,
                'model_type' => $this->getMorphClass(),
                'collection_name' => $collection,
            ]);
        }

    }

    public function isMediaCollectionEmpty(string $collection): bool
    {
        $mediaCollection = $this->findMediaFileCollection($collection);

        return $this
            ->mediaFiles
            ->where('collection_name', $mediaCollection->collectionName)
            ->isEmpty();
    }
}
