<?php

declare(strict_types=1);

namespace SyncCore;

enum ChangeType: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Skip = 'skip';
}