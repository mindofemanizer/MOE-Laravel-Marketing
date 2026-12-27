<?php

declare(strict_types=1);

namespace Moe\Marketing\Events;

/**
 * Dispatched when a customer is attributed to a marketing user for the first time.
 *
 * The audit log table is owned by the host application. Listen to this event
 * if the host wants to persist an audit trail.
 */
class AttributionAssigned
{
    public function __construct(
        public string|int $customerUserId,
        public string|int $marketingUserId,
        public string $source,
        public string|int|null $performedBy = null,
    ) {}
}
