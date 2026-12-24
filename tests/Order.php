<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

use DateTimeImmutable;
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Sync\Attributes\KeyOf;
use EugeneErg\Sync\Attributes\NewKey;

final readonly class Order
{
    /**
     * @param list<int>  $like
     * @param list<Line> $lines
     */
    public function __construct(
        #[NewKey(OrderView::class)]
        public string $id,
        #[KeyOf(OrderView::class, reference: true), A\GreaterThan(0)]
        public ?int $after = null,
        #[KeyOf(OrderView::class, reference: true), A\Count(max: 3)]
        public array $like = [],
        #[A\Each(Line::class), A\Count(max: 5)]
        public array $lines = [],
        #[A\Length(max: 5)]
        public ?string $note = null,
        #[A\Between(0, 1)]
        public float $discount = 0.0,
        public Speed $speed = Speed::Slow,
        public ?DateTimeImmutable $at = null,
        #[A\From('is_gift')]
        public bool $isGift = false,
        public ?Place $place = null,
        public Line|Place|null $either = null,
    ) {}
}
