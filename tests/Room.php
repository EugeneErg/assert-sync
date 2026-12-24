<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

final readonly class Room
{
    public function __construct(public int $number, public ?Place $place = null) {}
}
