<?php

namespace App\Jobs;

use App\Models\MediaFile;
use App\Services\MediaFile\MediaFileService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DeleteUnusedMediaFiles implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $unusedMediaFilesQuery = MediaFile::query()
            ->whereNotAttachedToAnyModel()
            ->whereNotUsedRecently();
        $unusedMediaFiles = $unusedMediaFilesQuery->get();
        $unusedMediaFilesQuery->delete();

        foreach ($unusedMediaFiles as $mediaFile) {
            app(MediaFileService::class)->deleteMediaFileFolder($mediaFile);
        }

    }
}
