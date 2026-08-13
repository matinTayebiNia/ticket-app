<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Exceptions;

use Modules\Ticketing\Domain\Enums\UserRole;
use RuntimeException;

/**
 * Rejects both out-of-order approval (actor is a level ahead/behind the
 * current step) and duplicate approval (the step already advanced past them).
 */
final class StepNotAssignableToActor extends RuntimeException
{
    public static function forRole(UserRole $actorRole, UserRole $requiredRole): self
    {
        return new self(sprintf(
            'Role "%s" cannot act on a step that requires "%s".',
            $actorRole->value,
            $requiredRole->value,
        ));
    }
}
