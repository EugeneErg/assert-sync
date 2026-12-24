<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

use EugeneErg\Assert\Attributes as A;

final readonly class Line
{
    public function __construct(#[A\Regex('/^[A-Z]{3}$/D')] public string $code, #[A\GreaterThanOrEqual(1)] public int $count = 1) {}
}
