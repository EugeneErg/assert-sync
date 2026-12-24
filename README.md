# eugene-erg/assert-sync

[sync](https://github.com/EugeneErg/sync) takes the commands of a front and asks a `Hydrator` whether their arguments are right. This one asks the attributes of [assert](https://github.com/EugeneErg/assert), and tells the front the same rules, so that it finds a mistake before the command is sent.

```bash
composer require eugene-erg/assert-sync
```

PHP 8.3+.

## The rules are written once

```php
use EugeneErg\Assert\Attributes as A;
use EugeneErg\Sync\Attributes\KeyOf;

final readonly class RenameBook
{
    public function __construct(
        #[KeyOf(BookView::class)]
        public int $id,
        #[A\NotBlank, A\Length(max: 200)]
        public string $title,
    ) {}
}
```

The server checks them:

```php
use EugeneErg\AssertSync\AssertHydrator;

$sync = new Sync(Compiler::compile($services), /* … */ hydrator: new AssertHydrator());
```

A command that breaks them is rejected with `invalid_args` and the place of every mistake: `/title`, `/lines/1/code`.

And [the schema](https://eugeneerg.github.io/docs/standards/sync/schema) tells them to the front:

```php
$document = Documentation::of(Compiler::compile($services), new AssertHydrator());
```

```json
"title": { "type": "string", "pattern": "\\S", "maxLength": 200 }
```

## With eugene-erg/framework

```php
$module->bind(Hydrator::class, AssertHydrator::class);
```

It is enough for both: `sync:schema` takes the rules from there too.

## What to know

- **An argument there is not** is refused, with `unknown`: a typo must not pass unseen. Inside a nested object it is so when its class says `#[A\Keys(extra: false)]`.
- **`#[A\From]` and `#[A\Keys]`** rename an argument for the front. Do not rename the keys of records, those with `#[KeyOf]` and `#[NewKey]`: sync looks for them by the names of PHP, and `sync:schema` tells of such a one.
- **A rule of a key** (`#[A\GreaterThan(0)]`) is checked by the server only. In the schema a key is a string with no rule, since a temporary one may be in its place.
- **What JSON Schema has no words for**, a comparison of two arguments or a callback, is not in the schema. The server checks it still.
- **A class that holds itself** is told to the front as an object at the place where it repeats.

The schema itself is made by [assert-open-api](https://github.com/EugeneErg/assert-open-api): OpenAPI 3.1 describes values by the same JSON Schema.

## License

MIT
