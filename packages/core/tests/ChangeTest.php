<?php

declare(strict_types=1);

namespace SyncCore\Tests;

use PHPUnit\Framework\TestCase;
use SyncCore\Change;
use SyncCore\ChangeType;
use SyncCore\Record;

final class ChangeTest extends TestCase
{
    public function testUpdateKeepsBeforeAndAfter(): void
    {
        $before = new Record('1', ['name' => 'ACME SRL']);
        $after = new Record('1', ['name' => 'ACME S.r.l.']);

        $change = new Change(ChangeType::Update, $after, $before, 'name differs');

        $this->assertSame(ChangeType::Update, $change->type);
        $this->assertSame('ACME SRL', $change->before?->data['name']);
        $this->assertSame('ACME S.r.l.', $change->record->data['name']);
    }
}