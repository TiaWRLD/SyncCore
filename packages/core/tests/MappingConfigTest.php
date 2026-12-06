<?php

declare(strict_types=1);

namespace SyncCore\Tests\Mapping;

use PHPUnit\Framework\TestCase;
use SyncCore\Mapping\MappingConfig;

final class MappingConfigTest extends TestCase
{
    public function testFromArrayBuildsConfig(): void
    {
        $config = MappingConfig::fromArray([
            'external_id' => 'customer_id',
            'updated_at' => 'ultima_modifica',
            'fields' => ['id' => 'customer_id', 'name' => 'nome'],
        ]);

        self::assertSame('customer_id', $config->externalId);
        self::assertSame('ultima_modifica', $config->updatedAt);
        self::assertSame(['id' => 'customer_id', 'name' => 'nome'], $config->fields);
    }

    public function testUpdatedAtIsOptional(): void
    {
        $config = MappingConfig::fromArray([
            'external_id' => 'customer_id',
            'fields' => ['id' => 'customer_id'],
        ]);

        self::assertNull($config->updatedAt);
    }

    public function testMissingExternalIdThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MappingConfig::fromArray(['fields' => []]);
    }

    public function testMissingFieldsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MappingConfig::fromArray(['external_id' => 'customer_id']);
    }

    public function testNonStringFieldSourceThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MappingConfig::fromArray([
            'external_id' => 'customer_id',
            'fields' => ['id' => 42],
        ]);
    }
}