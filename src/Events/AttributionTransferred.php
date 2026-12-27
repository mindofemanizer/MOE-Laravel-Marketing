<?php

declare(strict_types=1);

namespace Moe\Marketing\Events;

/**
 * Dispatched when a customer's attribution is moved to another marketing user.
 *
 * The audit log table is owned by the host application. Listen to this event
 * if the host wants to persist an audit trail.
 */
class AttributionTransferred
{
    public function __construct(
        public string|int $customerUserId,
        public string|int|null $fromMarketingUserId,
        public string|int $toMarketingUserId,
        public string|int|null $performedBy = null,
        public ?string $notes = null,
    ) {}
}
