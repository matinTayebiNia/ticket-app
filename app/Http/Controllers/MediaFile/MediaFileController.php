<?php

namespace App\Http\Controllers\api\v1\MediaFile;

use App\Http\Controllers\Controller;
use App\Http\Requests\api\v1\MediaFile\CreateUploadUrlRequest;
use App\Http\Requests\api\v1\MediaFile\StoreMediaFileRequest;
use App\Http\Requests\api\v1\MediaFile\UploadDoneRequest;
use App\Http\Resources\api\v1\MediaFile\MediaFileResource;
use App\Http\Resources\api\v1\MediaFile\TemporaryUploadUrlResource;
use App\Models\Company;
use App\Models\MediaFile;
use App\Models\User;
use App\Services\MediaFile\MediaFileService;
use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Jenssegers\Agent\Agent;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaFileController extends Controller
{
    /**
     * @var Company|User
     */
    protected Authenticatable $authenticatableUser;


    public function __construct(
        protected MediaFileService $service,
    ) {}

    //TODO : better exception handling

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

        return \Illuminate\Support\Facades\Response::success(
            data: [
                'ok' => $media !== null,
                'file' => MediaFileResource::make($media),
            ],
        );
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

    public function download(Request $request, string $mediaFile): StreamedResponse
    {
        $this->authenticatableUser = auth()->user();
        $mediaFileRecord = $this->authenticatableUser
            ->ownedMediaFiles()
            ->whereUuid($mediaFile)
            ->firstOrFail();

        return app(MediaFileService::class)
            ->downloadFile($mediaFileRecord);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function preview(Request $request): BinaryFileResponse
    {
        $uuid = $request->get('uuid');
        $platform = $request->get('platform');
        $ip = Crypt::decryptString($request->get('ip'));
        $browser = $request->get('browser');
        $agent = new Agent();

        if (
            $platform != $agent->platform() ||
            $ip !== $request->ip() ||
            $browser != $agent->browser()
        ) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $mediaFileRecord = MediaFile::query()
            ->whereUuid($uuid)
            ->firstOrFail();

        return response()->file(app(MediaFileService::class)->getFullFilePath($mediaFileRecord));
    }
}
