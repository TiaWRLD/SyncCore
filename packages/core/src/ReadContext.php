<?php

declare(strict_types=1);

namespace SyncCore;

final class ReadContext
{
    /** @param array<string, mixed> $options */
    public function __construct(
        public readonly array $options = [],
        public readonly ?Checkpoint $checkpoint = null,
    ) {
    }
}