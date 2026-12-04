<?php
declare(strict_types=1);

namespace SyncCore\Contract;

use SyncCore\ReadContext;
use SyncCore\Record;

interface Readable
{
    /** @return iterable<Record> */
    public function read(ReadContext $context): iterable;
}