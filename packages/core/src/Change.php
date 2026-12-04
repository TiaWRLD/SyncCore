<?php

declare(strict_types=1);

namespace SyncCore;

final class Change
{
    public function __construct(
        public readonly ChangeType $type,
        public readonly Record $record,
        public readonly ?Record $before = null,
        public readonly ?string $reason = null,
    ) {
    }
}