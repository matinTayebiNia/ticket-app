<?php

declare(strict_types=1);

use App\Enums\MediaFile\MediaFileFakeTypes;

return [

    /*
    |--------------------------------------------------------------------------
    | Media Files (existing in-house service)
    |--------------------------------------------------------------------------
    |
    | Wiring for App\Services\MediaFile\MediaFileService. The service itself
    | is untouched; this file only supplies the config keys it already reads.
    |
    */
    'media-files' => [
        'disk' => env('MEDIA_FILES_DISK', 'local'),
        'default_external_disk' => env('MEDIA_FILES_EXTERNAL_DISK', 's3'),
        'base_path' => env('MEDIA_FILES_BASE_PATH', 'media'),
        'delete_unattached_files_after' => (int) env('MEDIA_FILES_DELETE_UNATTACHED_AFTER_MINUTES', 60),
        'download_url_lift_time' => (int) env('MEDIA_FILES_DOWNLOAD_URL_LIFT_TIME', 10),
        'max_size' => (int) env('MEDIA_FILES_MAX_SIZE', 10240),
        'default-fakes' => [
            MediaFileFakeTypes::PDF->value => [
                base_path('Modules/Ticketing/Database/Fixtures/sample.pdf'),
            ],
            MediaFileFakeTypes::JPG->value => [
                base_path('Modules/Ticketing/Database/Fixtures/sample.jpg'),
            ],
            MediaFileFakeTypes::PNG->value => [
                base_path('Modules/Ticketing/Database/Fixtures/sample.png'),
            ],
        ],
    ],

];
