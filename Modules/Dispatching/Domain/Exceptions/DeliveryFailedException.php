<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\Exceptions;

use RuntimeException;

/**
 * Thrown after a failed attempt has already been recorded, purely to give
 * the queued job's own $tries/backoff() something to react to — the
 * outbox_messages row is already correctly updated by the time this throws.
 */
final class DeliveryFailedException extends RuntimeException {}
