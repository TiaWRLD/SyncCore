<?php

declare(strict_types=1);

namespace SyncCore\Tests;

use PHPUnit\Framework\TestCase;
use SyncCore\WriteResult;

final class WriteResultTest extends TestCase
{
    public function testDetectsErrors(): void
    {
        $this->assertFalse((new WriteResult(created: 2))->hasErrors());
        $this->assertTrue((new WriteResult(errors: ['152' => 'timeout']))->hasErrors());
    }
}