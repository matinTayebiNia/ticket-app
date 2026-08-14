<?php

namespace App\Http\Controllers\api\v1\MediaFile;

use App\Http\Controllers\Controller;
use App\Http\Requests\api\v1\MediaFile\CreateUploadUrlRequest;
use App\Http\Requests\api\v1\MediaFile\StoreMediaFileRequest;
use App\Http\Requests\api\v1\MediaFile\UploadDoneRequest;
use App\Http\Resources\Api\V1\MediaFile\MediaFileResource;
use App\Http\Resources\Api\V1\MediaFile\TemporaryUploadUrlResource;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\MediaFile\MediaFileService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaFileController extends Controller
{
    protected User $authenticatableUser;

    public function __construct(
        protected MediaFileService $service,
    ) {}

    // TODO : better exception handling — createUploadUrl/uploadDone (the
    // external/MinIO flow) are not wired into routes yet; the local store()
    // flow below is the only one currently in use.

    /**
     * @throws Exception
     */
    public function createUploadUrl(CreateUploadUrlRequest $request)
    {
        $this->authenticatableUser = auth()->user();
        [$mediaFile, $url] = $this->service
            ->forModel($this->authenticatableUser)
            ->disk(config('custom.media-files.default_external_disk'))
            ->createUploadUrl($request->validated('file_name'));

        return TemporaryUploadUrlResource::make([$mediaFile, $url]);
    }

    public function uploadDone(UploadDoneRequest $request)
    {
        $this->authenticatableUser = auth()->user();
        $media = $this->service
            ->forModel($this->authenticatableUser)
            ->disk(config('custom.media-files.default_external_disk'))
            ->uploadDone($request->validated('uuid'));

        return response()->json([
            'ok' => $media !== null,
            'file' => MediaFileResource::make($media),
        ]);
    }

    /**
     * @throws Exception
     */
    public function store(StoreMediaFileRequest $request): MediaFileResource
    {
        $this->authenticatableUser = auth()->user();
        $mediaFile = $this->authenticatableUser
            ->saveMediaFile($request->file('file'));

        return MediaFileResource::make($mediaFile);
    }

    public function download(Request $request): StreamedResponse
    {
        $mediaFileRecord = $this->getFileRecord($request);

        return app(MediaFileService::class)
            ->downloadFile($mediaFileRecord);
    }

    /**
     * jenssegers/agent is not installed in this project — the signed URL is
     * bound to the requester's IP and raw user-agent string instead of a
     * parsed platform/browser pair. See MediaFileService::generateUrlFor().
     */
    public function preview(Request $request): BinaryFileResponse
    {
        $mediaFileRecord = $this->getFileRecord($request);

        return response()->file(app(MediaFileService::class)->getFullFilePath($mediaFileRecord));
    }

    /**
     * @return mixed
     */
    public function getFileRecord(Request $request)
    {
        $uuid = $request->get('uuid');
        $ip = Crypt::decryptString($request->get('ip'));
        $agent = Crypt::decryptString($request->get('agent'));

        if ($ip !== $request->ip() || $agent !== (string) $request->userAgent()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $mediaFileRecord = MediaFile::query()
            ->whereUuid($uuid)
            ->firstOrFail();

        return $mediaFileRecord;
    }
}
