<?php

declare(strict_types=1);

namespace SyncCore\Tests\Mapping;

use PHPUnit\Framework\TestCase;
use SyncCore\Mapping\Mapper;
use SyncCore\Mapping\MappingConfig;

final class MapperTest extends TestCase
{
    private function mapper(array $config): Mapper
    {
        return new Mapper(MappingConfig::fromArray($config));
    }

    public function testBasicFlatMapping(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'updated_at' => 'ultima_modifica',
            'fields' => ['id' => 'customer_id', 'name' => 'nome'],
        ]);

        $result = $mapper->map([
            'customer_id' => '42',
            'nome' => 'Ada',
            'ultima_modifica' => '2024-01-15',
        ]);

        self::assertFalse($result->isSkipped());
        self::assertFalse($result->hasWarnings());
        self::assertSame('42', $result->record->externalId);
        self::assertSame(['id' => '42', 'name' => 'Ada'], $result->record->data);
        self::assertSame('2024-01-15', $result->record->updatedAt?->format('Y-m-d'));
        self::assertSame([], $result->record->meta);
    }

    public function testNestedDestinationAndSource(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => ['address.city' => 'indirizzo.città'],
        ]);

        $result = $mapper->map([
            'customer_id' => '1',
            'indirizzo' => ['città' => 'Milano'],
        ]);

        self::assertSame(['address' => ['city' => 'Milano']], $result->record->data);
    }

    public function testMissingExternalIdSkipsRow(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => [],
        ]);

        $result = $mapper->map(['nome' => 'Ada']);

        self::assertTrue($result->isSkipped());
        self::assertTrue($result->hasWarnings());
    }

    public function testMissingOptionalUpdatedAtProducesNullWithoutWarning(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'updated_at' => 'ultima_modifica',
            'fields' => [],
        ]);

        $result = $mapper->map(['customer_id' => '1']);

        self::assertFalse($result->isSkipped());
        self::assertNull($result->record->updatedAt);
        self::assertFalse($result->hasWarnings());
    }

    public function testMissingFieldProducesWarningButDoesNotSkip(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => ['name' => 'nome'],
        ]);

        $result = $mapper->map(['customer_id' => '1']);

        self::assertFalse($result->isSkipped());
        self::assertSame([], $result->record->data);
        self::assertTrue($result->hasWarnings());
    }

    public function testUnmappedTopLevelFieldGoesToMeta(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => ['name' => 'nome'],
        ]);

        $result = $mapper->map([
            'customer_id' => '1',
            'nome' => 'Ada',
            'telefono' => '0212345',
        ]);

        self::assertSame(['unmapped' => ['telefono' => '0212345']], $result->record->meta);
    }

    public function testNestedUnmappedSiblingIsNotReportedSeparately(): void
    {
        // Semplificazione v1 confermata: se "indirizzo.città" è mappato, l'intera
        // chiave di primo livello "indirizzo" è considerata consumata, anche se
        // "indirizzo.cap" non è mappato.
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => ['address.city' => 'indirizzo.città'],
        ]);

        $result = $mapper->map([
            'customer_id' => '1',
            'indirizzo' => ['città' => 'Milano', 'cap' => '20100'],
        ]);

        self::assertSame([], $result->record->meta);
    }

    public function testInvalidUpdatedAtProducesWarningAndNull(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'updated_at' => 'ultima_modifica',
            'fields' => [],
        ]);

        $result = $mapper->map([
            'customer_id' => '1',
            'ultima_modifica' => 'non-è-una-data',
        ]);

        self::assertNull($result->record->updatedAt);
        self::assertTrue($result->hasWarnings());
    }

    public function testBrokenNestedPathIsTreatedAsMissing(): void
    {
        $mapper = $this->mapper([
            'external_id' => 'customer_id',
            'fields' => ['city' => 'indirizzo.città'],
        ]);

        $result = $mapper->map([
            'customer_id' => '1',
            'indirizzo' => 'non un array',
        ]);

        self::assertSame([], $result->record->data);
        self::assertTrue($result->hasWarnings());
    }
}