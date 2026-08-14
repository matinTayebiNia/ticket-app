<?php

namespace App\Models;

use App\Services\MediaFile\MediaFileCollection;
use App\Services\MediaFile\MediaFileService;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * @property mixed $preview_link
 * @property mixed $download_link
 */
class MediaFile extends Model
{
    use HasUuid;

    protected $guarded = [];

    protected $casts = [
        'upload_expires_at' => 'datetime',
    ];

    public function ScopeWhereUuid(Builder $query, string $uuid): void
    {
        $query->where('uuid', $uuid);
    }

    public function scopeWhereCollection(Builder $query, string $collection): void
    {
        $query->where('collection_name', $collection);
    }

    public function scopeDetachMedia(Builder $query): void
    {
        $query->update([
            'model_id' => null,
            'model_type' => null,
            'collection_name' => null,
        ]);
    }

    public function scopeAttachMedia(Builder $query, Model $model, MediaFileCollection $collection): void
    {
        $query->update([
            'model_id' => $model->id,
            'model_type' => $model->getMorphClass(),
            'collection_name' => $collection->collectionName,
        ]);
    }

    public function scopeWhereAvailable(Builder $query): void
    {
        $query->whereNull('upload_expires_at');
    }

    public function scopeWhereNotAttachedToAnyModel(Builder $query): void
    {
        $query->whereNull(['model_id', 'model_type', 'collection_name']);
    }

    public function scopeWhereNotUsedRecently(Builder $query): Builder
    {
        return $query->where(
            column: 'updated_at',
            operator: '<',
            value: now()->subMinutes(config('custom.media-files.delete_unattached_files_after'))
        );
    }

    public function previewLink(): Attribute
    {
        return Attribute::get(
            function () {
                return app(MediaFileService::class)
                    ->generateUrlFor($this);
            }
        );
    }

    public function downloadLink(): Attribute
    {
        return Attribute::get(
            function () {
                return app(MediaFileService::class)
                    ->downloadUrlFor($this);
            }
        );
    }

    public function relativeFilePath(): Attribute
    {
        return Attribute::get(
            function () {
                return app(MediaFileService::class)
                    ->getFilePathFromProjectBase($this);
            }
        );
    }

    public function isAttached(): bool
    {
        return ! is_null($this->model_id) &&
            ! is_null($this->model_type) &&
            ! is_null($this->collection_name);
    }
}
