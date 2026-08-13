<?php

namespace App\Services\MediaFile;

use App\Enums\MediaFile\MediaFileCollectionTypes;

class MediaFileCollection
{
    public string $collectionName;

    public MediaFileCollectionTypes $collectionType;

    public ?string $collectionNameForTransfer = null;

    public function __construct()
    {
        $this->collectionType = MediaFileCollectionTypes::HAS_MANY;
    }

    public function setCollectionName(string $collectionName): static
    {
        $this->collectionName = $collectionName;

        return $this;
    }

    public function singleFile(): static
    {
        $this->collectionType = MediaFileCollectionTypes::HAS_ONE;

        return $this;
    }

    public function setCollectionNameForTransfer(string $name): static
    {
        $this->collectionNameForTransfer = $name;

        return $this;
    }

    public function acceptsSingleFile(): bool
    {
        return $this->collectionType === MediaFileCollectionTypes::HAS_ONE;
    }

    public function getCollectionNameForTransfer(): string
    {
        return $this->collectionNameForTransfer ?? $this->collectionName;
    }
}
