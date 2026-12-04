<?php

declare(strict_types=1);

namespace SyncCore;

final class WriteResult
{
    /** @param array<string, string> $errors messaggio di errore per externalId */
    public function __construct(
        public readonly int $created = 0,
        public readonly int $updated = 0,
        public readonly int $deleted = 0,
        public readonly array $errors = [],
    ) {
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}