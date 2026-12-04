<?php

declare(strict_types=1);

namespace SyncCore\Tests;

use PHPUnit\Framework\TestCase;
use SyncCore\Record;

final class RecordTest extends TestCase
{
    public function testHoldsData(): void
    {
        $record = new Record('152', ['name' => 'ACME SRL']);

        $this->assertSame('152', $record->externalId);
        $this->assertSame('ACME SRL', $record->data['name']);
        $this->assertNull($record->updatedAt);
    }
}