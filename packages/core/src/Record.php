<?php

declare(strict_types=1);

namespace SyncCore;

final class Record
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public readonly string $externalId,
        public readonly array $data,
        public readonly ?\DateTimeImmutable $updatedAt = null,
        public readonly array $meta = [],
    ) {
    }
}