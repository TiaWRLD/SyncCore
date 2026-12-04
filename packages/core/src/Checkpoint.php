<?php

declare(strict_types=1);

namespace SyncCore;

final class Checkpoint
{
    /** @param array<string, mixed> $state */
    public function __construct(
        public readonly array $state = [],
    ) {
    }
}