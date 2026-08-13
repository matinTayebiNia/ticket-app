<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Contracts\HasMediaFiles;
use App\Contracts\OwnsMediaFiles;
use App\Enums\User\UserFileCollection;
use App\Traits\InteractsWithMediaFiles;
use App\Traits\ManagesOwnedMediaFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Ticketing\Domain\Enums\UserRole;

class User extends Authenticatable implements HasMediaFiles, OwnsMediaFiles
{
    use HasFactory, InteractsWithMediaFiles,
        ManagesOwnedMediaFiles,
        Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    // 'role' is deliberately excluded: admins are seeded, never self-assigned via a request.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function registerMediaFileCollections(): void
    {
        self::addMediaFileCollection(UserFileCollection::ProfileImage->value)
            ->singleFile();
    }
}
