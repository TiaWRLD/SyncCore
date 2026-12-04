<?php
declare(strict_types=1);

namespace SyncCore\Contract;

use SyncCore\Checkpoint;

interface Checkpointable
{
    public function checkpoint(): ?Checkpoint;
}