<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

use EugeneErg\Sync\Attributes\Command;
use EugeneErg\Sync\Attributes\Lookup;

/** Is only described, and never asked. */
final class Shop
{
    /**
     * @param list<int> $ids
     *
     * @return list<OrderView>
     */
    #[Lookup(OrderView::class)]
    public function byIds(array $ids): array
    {
        return [];
    }

    #[Command('order')]
    public function order(Order $order): void {}
}
