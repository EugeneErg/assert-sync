<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

use EugeneErg\Sync\Attributes\Key;
use EugeneErg\Sync\Attributes\Type;

#[Type('order')]
final readonly class OrderView
{
    public function __construct(#[Key] public int $id) {}
}
