<?php

namespace App\Services\MediaFile;

use App\Contracts\OwnsMediaFiles;
use App\Exceptions\Addon\DBException;
use App\Models\MediaFile;
use Exception;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;

class MediaFileService
{
    private string $disk;

    private string $basePath;

    private int $downloadUrlLiftTime;

    private OwnsMediaFiles $model;

    public function __construct()
    {
        $this->disk = config('custom.media-files.disk');
        $this->basePath = config('custom.media-files.base_path');
        $this->downloadUrlLiftTime = (int) config('custom.media-files.download_url_lift_time');
    }

    private function sanitizeFileName(string $fileName): string
    {
        $fileName = preg_replace('#\p{C}+#u', '', $fileName);

        return str_replace(['#', '/', '\\', ' '], '-', $fileName);
    }

    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function forModel(OwnsMediaFiles $model): static
    {
        $this->model = $model;

        return $this;
    }

    /**
     * @throws Exception
     */
    public function saveFileAtomically(UploadedFile $file): MediaFile
    {

        $sanitizedFileName = $this->sanitizeFileName($file->getClientOriginalName());
        $extensionlessFileName = $this->originalFileName($sanitizedFileName);
        $fileName = $this->appendExtension($extensionlessFileName, pathinfo($sanitizedFileName, PATHINFO_EXTENSION));

        try {
            DB::beginTransaction();
            $mediaFileRecord = $this->model->ownedMediaFiles()->create([
                'name' => $extensionlessFileName,
                'file_name' => $fileName,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'disk' => $this->disk,
            ]);

            $generatedFilePath = $this->generateFilePath($mediaFileRecord->id);

            Storage::disk($this->disk)->deleteDirectory($generatedFilePath);

            $path = Storage::disk($this->disk)
                ->putFileAs(
                    $generatedFilePath, $file, $sanitizedFileName
                );
            if ($path) {
                DB::commit();

                return $mediaFileRecord;
            }

            DB::rollBack();
            Storage::disk($this->disk)->deleteDirectory($generatedFilePath);
            throw new RuntimeException;
        } catch (QueryException $exception) {
            DB::rollBack();
            throw DBException::throw($exception);
        }
    }

    public function saveAndCopyFileAtomically($fileName, $path): Model
    {
        $extensionlessFileName = $this->originalFileName($fileName);
        try {
            DB::beginTransaction();
            $mediaFileRecord = $this->model->ownedMediaFiles()->create([
                'name' => $extensionlessFileName,
                'file_name' => $fileName,
                'mime_type' => $this->getLocalFilesystem()->mimeType($path),
                'size' => $this->getLocalFilesystem()->size($path),
                'disk' => $this->disk,
            ]);

            $filePath = $this->getLocalFilesystem()->path($path);

            $generatedFilePath = $this->generateFilePath($mediaFileRecord->id);

            Storage::disk($this->disk)->deleteDirectory($generatedFilePath);

            $path = Storage::disk($this->disk)
                ->putFileAs(
                    $generatedFilePath, $filePath, $fileName);

            if ($path) {
                DB::commit();

                return $mediaFileRecord;
            }

            DB::rollBack();
            Storage::disk($this->disk)->deleteDirectory($generatedFilePath);
            throw new RuntimeException;
        } catch (QueryException $exception) {
            DB::rollBack();
            throw DBException::throw($exception);
        }
    }

    public function deleteFileAtomically(MediaFile $mediaFile): bool
    {
        $folderPath = $this->generateFilePath($mediaFile->id);

        try {
            DB::beginTransaction();
            $mediaFile->delete();

            $deleted = Storage::disk($this->disk)
                ->deleteDirectory($folderPath);

            if ($deleted) {
                DB::commit();

                return true;
            }
            DB::rollBack();
            throw new RuntimeException;
        } catch (QueryException $exception) {
            DB::rollBack();
            throw new RuntimeException;
        }

    }

    public function downloadFile(MediaFile $mediaFile): StreamedResponse
    {
        return Storage::disk($mediaFile->disk)
            ->download($this->generateFilePath($mediaFile->id, $mediaFile->file_name));
    }

    private function originalFileName(string $fileName): string
    {
        $extLength = strlen(pathinfo($fileName, PATHINFO_EXTENSION));

        return substr($fileName, 0, strlen($fileName) - ($extLength ? $extLength + 1 : 0));
    }

    private function appendExtension(string $file, ?string $extension): string
    {
        return $extension
            ? $file.'.'.$extension
            : $file;
    }

    public function generateFilePath(int $mediaFileId, ...$extras): string
    {
        $filePath = $this->basePath.'/'.$mediaFileId;

        foreach ($extras as $extra) {
            $filePath .= "/$extra";
        }

        return $filePath;
    }

    public function diskIsPrivate(string $disk): bool
    {
        return is_null(config("filesystems.disks.{$disk}.url"));
    }

    protected function ensureDiskExists(string $diskName): void
    {
        if (is_null(config("filesystems.disks.{$diskName}"))) {
            throw new RuntimeException('no disk found with name '.$diskName);
        }
    }

    public function generateUrlFor(MediaFile $mediaFile): string
    {
        switch (config('filesystems.disks.'.$mediaFile->disk.'.driver')) {
            case 'local':
                $isPrivate = $this->diskIsPrivate($mediaFile->disk);
                $filePath = $this->generateFilePath(
                    $mediaFile->id,
                    $mediaFile->file_name
                );

                return ! $isPrivate
                    ? Storage::disk($mediaFile->disk)
                        ->url($filePath)
                    : URL::signedRoute(
                        'media-files.preview',
                        [
                            'uuid' => $mediaFile->uuid,
                            'ip' => Crypt::encryptString(request()?->ip()),
                            // jenssegers/agent is not installed in this project;
                            // the raw user agent string is a sufficient binding
                            // factor alongside the signed URL and IP check.
                            'agent' => Crypt::encryptString((string) request()?->userAgent()),
                        ],
                        now()->addMinutes()
                    );

            case 's3':
                $disk = Storage::disk($mediaFile->disk);
                $client = $disk->getClient();

                $command = $client->getCommand('GetObject', [
                    'Bucket' => config('filesystems.disks.'.$mediaFile->disk.'.bucket'),
                    'Key' => $this->generateFilePath($mediaFile->id, $mediaFile->file_name),
                ]);

                $request = $client->createPresignedRequest($command, now()->addMinutes(30));

                return (string) $request->getUri();

            default:
                return '';
        }
    }

    public function downloadUrlFor(MediaFile $mediaFile): string
    {
        switch (config('filesystems.disks.'.$mediaFile->disk.'.driver')) {
            case 'local':
                $isPrivate = $this->diskIsPrivate($mediaFile->disk);
                $filePath = $this->generateFilePath(
                    $mediaFile->id,
                    $mediaFile->file_name
                );

                return ! $isPrivate
                    ? Storage::disk($mediaFile->disk)
                        ->url($filePath)
                    : URL::signedRoute('media-files.download', [
                        'uuid' => $mediaFile->uuid,
                        'ip' => Crypt::encryptString(request()?->ip()),
                        'agent' => Crypt::encryptString((string) request()?->userAgent()),
                    ],
                        now()->addMinutes($this->downloadUrlLiftTime)
                    );

            case 's3':
                return $this->generateUrlFor($mediaFile);
            default:
                return '';
        }
    }

    public function deleteMediaFileFolder(MediaFile $mediaFile): bool
    {
        return Storage::disk($mediaFile->disk)
            ->deleteDirectory($this->generateFilePath($mediaFile->id));
    }

    public function getFullFilePath(MediaFile $mediaFile): ?string
    {
        return Storage::disk($mediaFile->disk)
            ->path($this->generateFilePath($mediaFile->id, $mediaFile->file_name));
    }

    public function getFilePathFromProjectBase(MediaFile $mediaFile): ?string
    {
        return str($this->getFullFilePath($mediaFile))
            ->replaceFirst(base_path(), '')
            ->ltrim('\\/')
            ->toString();
    }

    private function getLocalFilesystem(): Filesystem
    {
        return Storage::disk('local');
    }

    public function createUploadUrl(string $fileName): array
    {
        $sanitizedFileName = $this->sanitizeFileName($fileName);
        $extensionlessFileName = $this->originalFileName($sanitizedFileName);
        $fileName = $this->appendExtension($extensionlessFileName, pathinfo($sanitizedFileName, PATHINFO_EXTENSION));
        $expiresAt = now()->addHour();

        try {
            DB::beginTransaction();
            $mediaFileRecord = $this->model->ownedMediaFiles()->create([
                'name' => $extensionlessFileName,
                'file_name' => $fileName,
                'mime_type' => null,
                'size' => 0,
                'disk' => $this->disk,
                'upload_expires_at' => $expiresAt,
            ]);

            $generatedFilePath = $this->generateFilePath($mediaFileRecord->id, $mediaFileRecord->file_name);

            $disk = Storage::disk($this->disk);
            $client = $disk->getClient();

            $command = $client->getCommand('PutObject', [
                'Bucket' => config('filesystems.disks.'.$this->disk.'.bucket'),
                'Key' => $generatedFilePath,
            ]);

            $request = $client->createPresignedRequest($command, $expiresAt);
            $url = (string) $request->getUri();

            DB::commit();
        } catch (QueryException $exception) {
            DB::rollBack();
            throw DBException::throw($exception);
        }

        return [$mediaFileRecord, $url];
    }

    public function uploadDone(string $uuid): ?MediaFile
    {
        $mediaFile = MediaFile::where('uuid', $uuid)->firstOrFail();
        $disk = Storage::disk($this->disk);

        $path = $this->generateFilePath($mediaFile->id, $mediaFile->file_name);
        $size = $disk->size($path);
        if (! $disk->exists($path) || $size <= 0) {
            return null;
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $mime = MimeTypes::getDefault()->getMimeTypes($ext)[0] ?? 'application/octet-stream';

        $mediaFile->update([
            'mime_type' => $mime,
            'size' => $size,
            'upload_expires_at' => null,
        ]);

        return $mediaFile;
    }
}
