<?php

declare(strict_types=1);

namespace SyncCore\Tests\Testing;

use PHPUnit\Framework\TestCase;
use SyncCore\Change;
use SyncCore\ChangeType;
use SyncCore\ReadContext;
use SyncCore\Record;
use SyncCore\Testing\InMemoryConnector;

final class InMemoryConnectorTest extends TestCase
{
    public function testReadReturnsInitialRecords(): void
    {
        $connector = new InMemoryConnector([new Record('1', ['name' => 'Ada'])]);

        $read = iterator_to_array($connector->read(new ReadContext()), false);

        self::assertCount(1, $read);
        self::assertSame('1', $read[0]->externalId);
    }

    public function testCreateThenUpdate(): void
    {
        $connector = new InMemoryConnector();
        $v1 = new Record('1', ['name' => 'Ada']);
        $v2 = new Record('1', ['name' => 'Ada Lovelace']);

        $r1 = $connector->write([new Change(ChangeType::Create, $v1)]);
        $r2 = $connector->write([new Change(ChangeType::Update, $v2, before: $v1)]);

        self::assertSame(1, $r1->created);
        self::assertSame(1, $r2->updated);
        self::assertFalse($r1->hasErrors());
        self::assertSame($v2, $connector->all()[0]);
    }

    public function testDuplicateCreateIsReportedAsError(): void
    {
        $record = new Record('1', ['name' => 'Ada']);
        $connector = new InMemoryConnector([$record]);

        $result = $connector->write([new Change(ChangeType::Create, $record)]);

        self::assertSame(0, $result->created);
        self::assertTrue($result->hasErrors());
        self::assertArrayHasKey('1', $result->errors);
    }

    public function testUpdateOfMissingRecordIsReportedAsError(): void
    {
        $connector = new InMemoryConnector();
        $record = new Record('1', ['name' => 'Ada']);

        $result = $connector->write([new Change(ChangeType::Update, $record, before: $record)]);

        self::assertSame(0, $result->updated);
        self::assertTrue($result->hasErrors());
        self::assertSame([], $connector->all());
    }

    public function testWriteRejectsDeleteAndSkip(): void
    {
        $record = new Record('1', ['name' => 'Ada']);
        $connector = new InMemoryConnector([$record]);

        $result = $connector->write([
            new Change(ChangeType::Delete, $record, before: $record),
            new Change(ChangeType::Skip, new Record('2', [])),
        ]);

        self::assertCount(2, $result->errors);
        self::assertCount(1, $connector->all());
    }

    public function testDeleteRemovesRecord(): void
    {
        $record = new Record('1', ['name' => 'Ada']);
        $connector = new InMemoryConnector([$record]);

        $result = $connector->delete([new Change(ChangeType::Delete, $record, before: $record)]);

        self::assertSame(1, $result->deleted);
        self::assertSame([], $connector->all());
    }

    public function testDeleteRejectsOtherTypesAndMissingRecords(): void
    {
        $record = new Record('1', ['name' => 'Ada']);
        $connector = new InMemoryConnector([$record]);

        $result = $connector->delete([
            new Change(ChangeType::Create, $record),
            new Change(ChangeType::Delete, new Record('9', []), before: new Record('9', [])),
        ]);

        self::assertSame(0, $result->deleted);
        self::assertCount(2, $result->errors);
        self::assertCount(1, $connector->all());
    }

    public function testCheckpointIsNullUntilFirstChange(): void
    {
        $connector = new InMemoryConnector([new Record('1', [])]);
        self::assertNull($connector->checkpoint());

        $connector->write([new Change(ChangeType::Create, new Record('2', []))]);

        self::assertSame(['version' => 1], $connector->checkpoint()?->state);
    }
}