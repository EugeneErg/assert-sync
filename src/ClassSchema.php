<?php

declare(strict_types=1);

namespace EugeneErg\AssertSync;

use EugeneErg\Assert\Assert;
use EugeneErg\AssertOpenApi\SchemaExporter;
use EugeneErg\OpenApi\Builder;
use EugeneErg\OpenApi\Components;
use EugeneErg\OpenApi\Components\Schemas\Untyped\Schemas;
use EugeneErg\OpenApi\Info;
use EugeneErg\OpenApi\Openapi;
use EugeneErg\OpenApi\Version;
use stdClass;

/**
 * What a class takes, as one JSON Schema: OpenAPI 3.1 writes its schemas by the same standard.
 *
 * @internal
 */
final readonly class ClassSchema
{
    private const string PREFIX = '#/components/schemas/';

    /** No class has such a name. */
    private const string ROOT = '-root';

    private function __construct(private mixed $schemas) {}

    /** @param class-string $class */
    public static function of(string $class): stdClass
    {
        $export = (new SchemaExporter())->export(Assert::attributes($class));
        $document = new Openapi(
            new Info('', ''),
            new Components(schemas: new Schemas(...[self::ROOT => $export->schema, ...$export->components])),
            version: Version::V310,
        );
        $written = (new Builder(...[self::ROOT => $document]))->prepareToSave()[self::ROOT] ?? null;
        $schemas = self::field(self::field($written, 'components'), 'schemas');
        $schema = (new self($schemas))->whole(self::field($schemas, self::ROOT), []);

        return (object) ['properties' => new stdClass(), ...($schema instanceof stdClass ? get_object_vars($schema) : []), 'additionalProperties' => false];
    }

    /**
     * With the classes inside in the place of the references to them.
     *
     * @param array<string, string> $inside the classes it is in
     */
    private function whole(mixed $value, array $inside): mixed
    {
        if (\is_array($value)) {
            return array_map(fn(mixed $one): mixed => $this->whole($one, $inside), $value);
        }

        if (!$value instanceof stdClass) {
            return $value;
        }

        $reference = $value->{'$ref'} ?? null;

        if (!\is_string($reference)) {
            return (object) array_map(fn(mixed $one): mixed => $this->whole($one, $inside), get_object_vars($value));
        }

        $name = substr($reference, \strlen(self::PREFIX));

        return isset($inside[$name])
            ? (object) ['type' => 'object'] // a class that holds itself: the front is told so much, and the server checks the rest
            : $this->whole(self::field($this->schemas, $name), [...$inside, $name => $name]);
    }

    private static function field(mixed $object, string $name): mixed
    {
        return $object instanceof stdClass ? $object->{$name} ?? null : null;
    }
}
