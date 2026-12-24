<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync\Tests;

use DateTimeImmutable;
use EugeneErg\AssertSync\AssertHydrator;
use EugeneErg\Sync\Contracts\InvalidArguments;
use EugeneErg\Sync\Contracts\Violation;
use EugeneErg\Sync\Schema\Compiler;
use EugeneErg\Sync\Schema\Documentation;
use EugeneErg\SyncSchema\Compatibility;
use EugeneErg\SyncSchema\JsonSchema;
use JsonException;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use stdClass;

/**
 * @internal
 */
#[CoversNamespace('EugeneErg\AssertSync')]
final class AssertHydratorTest extends TestCase
{
    /**
     * @throws InvalidArguments
     * @throws JsonException
     */
    public function testBuildsWhatPasses(): void
    {
        self::assertEquals(new Order('tmp_1'), $this->hydrate('{"id":"tmp_1"}'));
        self::assertEquals(
            new Order('tmp_1', 5, [6, 7], [new Line('ABC', 2), new Line('DEF')], 'Quick', 0.5, Speed::Fast, new DateTimeImmutable('2026-02-03T04:05:06+00:00'), true, new Place('Riga', new Place('Latvia'))),
            $this->hydrate('{"id":"tmp_1","after":5,"like":[6,7],"lines":[{"code":"ABC","count":2},{"code":"DEF"}],"note":"Quick","discount":0.5,"speed":"fast","at":"2026-02-03T04:05:06+00:00","is_gift":true,"place":{"name":"Riga","inside":{"name":"Latvia"}}}'),
        );
        self::assertInstanceOf(Nothing::class, (new AssertHydrator())->hydrate(Nothing::class, []));
    }

    /**
     * @param list<string> $expected
     *
     * @throws JsonException
     */
    #[DataProvider('provideTellsWhatIsWrongCases')]
    public function testTellsWhatIsWrong(string $json, array $expected): void
    {
        try {
            $this->hydrate($json);
        } catch (InvalidArguments $exception) {
            self::assertTrue(array_is_list($exception->violations));
            self::assertSame($expected, array_map(static fn(Violation $violation): string => "{$violation->pointer} {$violation->code}: {$violation->detail}", $exception->violations));

            return;
        }

        self::fail('It was taken.');
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function provideTellsWhatIsWrongCases(): iterable
    {
        yield 'nothing' => ['{}', ['/id exists: id must exist']];

        yield 'rules, deep and all at once' => ['{"id":"a","after":0,"note":"Quicker","lines":[{"code":"ABC"},{"code":"abc","count":0}]}', [
            '/after greaterThan: after must be greater than 0',
            '/lines/1/code regex: lines[1].code must match "/^[A-Z]{3}$/D"',
            '/lines/1/count greaterThanOrEqual: lines[1].count must be greater than or equal to 1',
            '/note lessThanOrEqual: length of note must be less than or equal to 5',
        ]];

        yield 'types' => ['{"id":5,"speed":"slower","discount":"1"}', [
            '/id type: id must be of type string, int given',
            '/discount type: discount must be of type int|float, string given',
            '/speed in: speed must be one of ["slow", "fast"]',
        ]];

        yield 'one of these' => ['{"id":"a","at":"yesterday"}', ['/at any: at must be a date and time (RFC 3339) or at must be a date (YYYY-MM-DD)']];

        yield 'one of these classes' => ['{"id":"a","either":{}}', ['/either/code any: either.code must exist or either.name must exist']];

        yield 'what there is not' => ['{"id":"a","ntoe":"x","7":1,"a/b~c":2}', [
            '/ntoe unknown: There is no such argument.', '/7 unknown: There is no such argument.', '/a~1b~0c unknown: There is no such argument.',
        ]];

        yield 'by the name in PHP' => ['{"id":"a","isGift":true}', ['/isGift unknown: There is no such argument.']];

        yield 'both' => ['{"ntoe":"x"}', ['/id exists: id must exist', '/ntoe unknown: There is no such argument.']];
    }

    /** @throws JsonException */
    public function testTheFrontIsToldTheSameRules(): void
    {
        self::assertEquals(json_decode((string) file_get_contents(__DIR__ . '/order.json'), flags: JSON_THROW_ON_ERROR), (new AssertHydrator())->describe(Order::class)->data);
    }

    /** @throws ReflectionException */
    public function testSyncTakesTheRules(): void
    {
        $document = Documentation::of(Compiler::compile([Shop::class]), new AssertHydrator());
        $arguments = ($document->commands['order'] ?? null)?->arguments->schema?->data;

        self::assertInstanceOf(stdClass::class, $arguments);
        self::assertInstanceOf(stdClass::class, $arguments->properties);
        self::assertEquals((object) ['type' => ['string', 'null']], $arguments->properties->after ?? null);
        self::assertEquals((object) ['type' => 'array', 'items' => (object) ['type' => 'string'], 'maxItems' => 3], $arguments->properties->like ?? null);
        self::assertSame([], Compatibility::breaks($document, $document));
    }

    public function testAClassWithoutArgumentsTakesNothing(): void
    {
        self::assertEquals(JsonSchema::of(['type' => 'object', 'properties' => [], 'additionalProperties' => false]), (new AssertHydrator())->describe(Nothing::class));
    }

    /**
     * As sync gives it, the keys being what they are in PHP already.
     *
     * @throws InvalidArguments
     * @throws JsonException
     */
    private function hydrate(string $json): Order
    {
        $data = json_decode($json, flags: JSON_THROW_ON_ERROR);
        self::assertInstanceOf(stdClass::class, $data);
        $named = [];

        foreach (get_object_vars($data) as $name => $value) {
            $named[(string) $name] = $value;
        }

        return (new AssertHydrator())->hydrate(Order::class, $named);
    }
}
