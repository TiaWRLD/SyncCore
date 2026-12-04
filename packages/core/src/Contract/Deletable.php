<?php
declare(strict_types=1);

namespace SyncCore\Contract;

use SyncCore\Change;
use SyncCore\WriteResult;

interface Deletable
{
    /** @param iterable<Change> $changes solo Delete */
    public function delete(iterable $changes): WriteResult;
}