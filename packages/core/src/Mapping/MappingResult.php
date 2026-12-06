<?php

declare(strict_types=1);

namespace SyncCore\Mapping;

use SyncCore\Record;

final class MappingResult
{
    /** @param list<string> $warnings */
    public function __construct(
        public readonly ?Record $record,
        public readonly array $warnings = [],
    ) {
    }

    public function isSkipped(): bool
    {
        return $this->record === null;
    }

    public function hasWarnings(): bool
    {
        return $this->warnings !== [];
    }
}