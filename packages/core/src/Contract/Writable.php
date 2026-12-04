<?php
declare(strict_types=1);

namespace SyncCore\Contract;

use SyncCore\Change;
use SyncCore\WriteResult;

interface Writable
{
    /** @param iterable<Change> $changes Create e Update */
    public function write(iterable $changes): WriteResult;
}