<?php

declare(strict_types=1);

namespace Modules\Ticketing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Ticketing\Domain\Enums\UserRole;

/**
 * @property int $id
 * @property int $order
 * @property string $name
 * @property UserRole $required_role
 */
class ApprovalStep extends Model
{
    protected $fillable = ['order', 'name', 'required_role'];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'required_role' => UserRole::class,
        ];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('order');
    }

    public static function maxOrder(): int
    {
        return (int) static::max('order');
    }
}
