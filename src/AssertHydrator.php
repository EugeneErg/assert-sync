<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync;

use EugeneErg\Assert\Assert;
use EugeneErg\Assert\ValidationException;
use EugeneErg\Assert\Violation as Broken;
use EugeneErg\Sync\Contracts\Describer;
use EugeneErg\Sync\Contracts\Hydrator;
use EugeneErg\Sync\Contracts\InvalidArguments;
use EugeneErg\Sync\Contracts\Violation;
use EugeneErg\SyncSchema\JsonSchema;
use Override;
use stdClass;

/** The arguments of reads and commands are checked by the attributes of Assert, and the front is told the same rules. */
final readonly class AssertHydrator implements Describer, Hydrator
{
    /** @throws InvalidArguments with all that is wrong */
    #[Override]
    public function hydrate(string $class, array $data): object
    {
        $known = array_intersect_key($data, self::keys($class));
        $strange = array_map(
            static fn(int|string $name): Violation => new Violation(self::pointer([$name]), 'unknown', 'There is no such argument.'),
            array_keys(array_diff_key($data, $known)),
        );

        try {
            $object = Assert::hydrate($class, array_map(self::plain(...), $known));
        } catch (ValidationException $exception) {
            throw new InvalidArguments([...array_map(self::violation(...), $exception->violations), ...$strange]);
        }

        return $strange === [] ? $object : throw new InvalidArguments($strange);
    }

    #[Override]
    public function describe(string $class): JsonSchema
    {
        return new JsonSchema(ClassSchema::of($class));
    }

    /**
     * @param class-string $class
     *
     * @return array<int|string> by the names the front gives
     */
    private static function keys(string $class): array
    {
        $keys = [];

        foreach (Assert::parameters($class) as $parameter) {
            $keys[$parameter->key] = $parameter->key;
        }

        return $keys;
    }

    /** An object of JSON comes from sync as stdClass, and Assert takes arrays. */
    private static function plain(mixed $value): mixed
    {
        $value = $value instanceof stdClass ? get_object_vars($value) : $value;

        return \is_array($value) ? array_map(self::plain(...), $value) : $value;
    }

    private static function violation(Broken $broken): Violation
    {
        // "one of these" has no place of its own: it is where the first of them looks
        $path = $broken->code === Broken::ANY ? ($broken->alternatives[0][0] ?? $broken)->path : $broken->path;

        return new Violation(self::pointer($path), $broken->code, $broken->message);
    }

    /** @param list<int|string> $path */
    private static function pointer(array $path): string
    {
        return implode('', array_map(static fn(int|string $name): string => '/' . strtr((string) $name, ['~' => '~0', '/' => '~1']), $path));
    }
}
