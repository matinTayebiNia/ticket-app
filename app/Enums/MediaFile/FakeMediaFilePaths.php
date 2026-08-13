<?php

namespace App\Enums\MediaFile;

enum FakeMediaFilePaths: string
{
    public const BASE_PATH = 'static/defaults/media-files/';
    case PNG_1 = self::BASE_PATH.'default.png';
    case PDF_1 = self::BASE_PATH.'default.pdf';
    case JPG_1 = self::BASE_PATH.'default.jpg';

}
