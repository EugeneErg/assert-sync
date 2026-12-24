<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

/** Holds itself, and through the room too. */
final readonly class Place
{
    public function __construct(public string $name, public ?self $inside = null, public ?Room $room = null) {}
}
