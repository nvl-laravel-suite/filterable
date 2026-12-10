<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Nvl\Filterable\Definitions\FilterDefinition;
use Nvl\Filterable\Definitions\FilterSchema;
use Nvl\Filterable\Definitions\ModelMethodHandler;
use Nvl\Filterable\Definitions\SortDefinition;
use Nvl\Filterable\Enums\FilterableResponseCode;
use Nvl\Filterable\Enums\FilterOperator;
use Nvl\Filterable\Enums\FilterValueType;
use Nvl\Filterable\Exceptions\FilterableException;
use Nvl\Filterable\Input\RequestParamsAdapter;
use Nvl\Filterable\Services\FilterCriterionNormalizer;
use Nvl\Filterable\Tests\Fixtures\ConsumerQueryFilters;

it('rejects invalid offsets and trailing input rather than normalizing another filter value', function (FilterValueType $type, string $value): void {
    $definition = new FilterDefinition('value', 'value', $type);
    $schema = new FilterSchema([$definition], []);
    expect(fn () => (new FilterCriterionNormalizer)->filters([
        ['alias' => 'value', 'operator' => FilterOperator::Equals, 'value' => $value],
    ], $schema))->toThrow(FilterableException::class);
})->with([
    'offset hour overflow' => [FilterValueType::DateTime, '2026-01-01T12:00:00+24:00'],
    'offset minute overflow' => [FilterValueType::DateTime, '2026-01-01T12:00:00+01:60'],
    'negative offset overflow' => [FilterValueType::DateTime, '2026-01-01T12:00:00-99:99'],
    'instant trailing newline' => [FilterValueType::DateTime, "2026-01-01T12:00:00Z\n"],
    'integer trailing newline' => [FilterValueType::Integer, "12\n"],
    'decimal trailing newline' => [FilterValueType::Decimal, "12.5\n"],
]);

it('rejects trailing newlines in declared aliases and database paths', function (Closure $definition): void {
    expect($definition)->toThrow(FilterableException::class);
})->with([
    'filter alias' => [fn () => new FilterDefinition("name\n", 'name')],
    'filter column' => [fn () => new FilterDefinition('name', "name\n")],
    'filter relation column' => [fn () => new FilterDefinition('name', "group.name\n")],
    'sort alias' => [fn () => new SortDefinition("name\n", 'name')],
    'sort column' => [fn () => new SortDefinition('name', "name\n")],
]);

it('rejects malformed filter definitions', function (Closure $definition, string $message): void {
    expect($definition)->toThrow(FilterableException::class, $message);
})->with([
    'empty operator list' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', operators: []),
        'list of operators',
    ],
    'associative operator list' => [
        fn (): FilterDefinition => new FilterDefinition(
            'name',
            'name',
            operators: ['operator' => FilterOperator::Equals],
        ),
        'operators must be a list',
    ],
    'invalid operator member' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', operators: ['equals']),
        'invalid operator',
    ],
    'duplicate operator' => [
        fn (): FilterDefinition => new FilterDefinition(
            'name',
            'name',
            operators: [FilterOperator::Equals, FilterOperator::Equals],
        ),
        'duplicate operators',
    ],
    'missing enum values' => [
        fn (): FilterDefinition => new FilterDefinition('status', 'status', FilterValueType::Enum),
        'must declare allowed values',
    ],
    'unexpected enum values' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', enumValues: ['alpha']),
        'Only enum filter',
    ],
    'associative enum values' => [
        fn (): FilterDefinition => new FilterDefinition(
            'status',
            'status',
            FilterValueType::Enum,
            enumValues: ['status' => 'active'],
        ),
        'values must be a list',
    ],
    'empty enum value' => [
        fn (): FilterDefinition => new FilterDefinition(
            'status',
            'status',
            FilterValueType::Enum,
            enumValues: [''],
        ),
        'non-empty strings',
    ],
    'invalid enum value type' => [
        fn (): FilterDefinition => new FilterDefinition(
            'status',
            'status',
            FilterValueType::Enum,
            enumValues: [1],
        ),
        'non-empty strings',
    ],
    'duplicate enum value' => [
        fn (): FilterDefinition => new FilterDefinition(
            'status',
            'status',
            FilterValueType::Enum,
            enumValues: ['active', 'active'],
        ),
        'duplicate values',
    ],
    'empty relation segment' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'relation..name'),
        'invalid column',
    ],
]);

it('rejects malformed filter schemas', function (Closure $schema, string $message): void {
    expect($schema)->toThrow(FilterableException::class, $message);
})->with([
    'associative filters' => [
        fn (): FilterSchema => new FilterSchema(
            filters: ['name' => new FilterDefinition('name', 'name')],
            sorts: [],
        ),
        'Filter definitions must be a list',
    ],
    'invalid filter member' => [
        fn (): FilterSchema => new FilterSchema(filters: ['name'], sorts: []),
        'Filter definitions are invalid',
    ],
    'associative sorts' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [],
            sorts: ['name' => new SortDefinition('name', 'name')],
        ),
        'Sort definitions must be a list',
    ],
    'invalid sort member' => [
        fn (): FilterSchema => new FilterSchema(filters: [], sorts: ['name']),
        'Sort definitions are invalid',
    ],
    'associative defaults' => [
        fn (): FilterSchema => new FilterSchema(filters: [], sorts: [], defaultSorts: ['sort' => 'name']),
        'Default sorts must be a list',
    ],
    'invalid default member' => [
        fn (): FilterSchema => new FilterSchema(filters: [], sorts: [], defaultSorts: [1]),
        'non-empty strings',
    ],
    'empty default member' => [
        fn (): FilterSchema => new FilterSchema(filters: [], sorts: [], defaultSorts: ['']),
        'non-empty strings',
    ],
    'double-prefixed default' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [],
            sorts: [new SortDefinition('name', 'name')],
            defaultSorts: ['--name'],
        ),
        'not declared',
    ],
    'duplicate default' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [],
            sorts: [new SortDefinition('name', 'name')],
            defaultSorts: ['name', '-name'],
        ),
        'Duplicate default sorts',
    ],
    'excess defaults' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [],
            sorts: [new SortDefinition('name', 'name'), new SortDefinition('id', 'id')],
            defaultSorts: ['name', 'id'],
            maximumSorts: 1,
        ),
        'Default sorts exceed',
    ],
    'duplicate filter alias' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [
                new FilterDefinition('name', 'name'),
                new FilterDefinition('name', 'other_name'),
            ],
            sorts: [],
        ),
        'Duplicate filter alias',
    ],
    'duplicate sort alias' => [
        fn (): FilterSchema => new FilterSchema(
            filters: [],
            sorts: [
                new SortDefinition('name', 'name'),
                new SortDefinition('name', 'other_name'),
            ],
        ),
        'Duplicate sort alias',
    ],
]);

it('rejects invalid schema limits', function (
    int $filters,
    int $sorts,
    int $values,
    int $length,
    string $message,
): void {
    expect(fn () => new FilterSchema(
        filters: [],
        sorts: [],
        maximumFilters: $filters,
        maximumSorts: $sorts,
        maximumValuesPerFilter: $values,
        maximumStringLength: $length,
    ))->toThrow(FilterableException::class, $message);
})->with([
    'zero filters' => [0, 1, 1, 1, 'Maximum filters'],
    'excess filters' => [101, 1, 1, 1, 'Maximum filters'],
    'zero sorts' => [1, 0, 1, 1, 'Maximum sorts'],
    'excess sorts' => [1, 26, 1, 1, 'Maximum sorts'],
    'zero values' => [1, 1, 0, 1, 'Maximum values'],
    'excess values' => [1, 1, 1_001, 1, 'Maximum values'],
    'zero length' => [1, 1, 1, 0, 'Maximum string length'],
    'excess length' => [1, 1, 1, 10_001, 'Maximum string length'],
]);

it('rejects malformed query transport variants', function (array $query, string $message): void {
    $schema = new FilterSchema(
        filters: [
            new FilterDefinition('name', 'name', operators: [FilterOperator::Equals, FilterOperator::In]),
        ],
        sorts: [
            new SortDefinition('name', 'name'),
        ],
        maximumFilters: 1,
        maximumSorts: 1,
    );

    expect(fn () => app(ConsumerQueryFilters::class)->fromQuery($query, $schema))
        ->toThrow(FilterableException::class, $message);
})->with([
    'scalar filter container' => [['filter' => 'name'], 'must be an object'],
    'integer filter alias' => [['filter' => ['name']], 'aliases must be strings'],
    'unsafe unknown alias' => [['filter' => ['name;drop' => 'value']], 'Unknown filter alias'],
    'scalar sort container' => [['sort' => 1], 'string or object'],
    'non-string sort list value' => [['sort' => [1]], 'non-empty strings'],
    'empty sort list value' => [['sort' => ['']], 'non-empty strings'],
    'unknown sort' => [['sort' => 'private'], 'Unknown sort alias'],
    'double-prefix sort' => [['sort' => '--name'], 'Unknown sort alias'],
    'empty associative direction' => [['sort' => ['name' => null]], 'direction must be asc or desc'],
]);

it('normalizes comma-separated sets and associative sort directions', function (): void {
    $schema = new FilterSchema(
        filters: [
            new FilterDefinition('name', 'name', operators: [FilterOperator::In]),
        ],
        sorts: [
            new SortDefinition('name', 'name'),
        ],
    );
    $set = app(ConsumerQueryFilters::class)->fromQuery([
        'filter' => [
            'name' => ['operator' => 'in', 'value' => 'Alpha,Beta'],
        ],
        'sort' => ['name' => 'DESC'],
    ], $schema);

    expect($set['filters'][0]['value'])->toBe(['Alpha', 'Beta'])
        ->and($set['sorts'][0]['direction'])->toBe('desc');
});

it('rejects invalid normalization shapes and values', function (
    FilterDefinition $definition,
    FilterOperator $operator,
    mixed $value,
    FilterSchema $schema,
    string $message,
): void {
    expect(fn () => app(FilterCriterionNormalizer::class)->normalize(
        ['alias' => $definition->alias, 'operator' => $operator, 'value' => $value],
        $definition,
        $schema,
    ))->toThrow(FilterableException::class, $message);
})->with([
    'single array' => [
        new FilterDefinition('name', 'name'),
        FilterOperator::Equals,
        ['name'],
        new FilterSchema(filters: [], sorts: []),
        'one scalar value',
    ],
    'associative set' => [
        new FilterDefinition('name', 'name', operators: [FilterOperator::In]),
        FilterOperator::In,
        ['name' => 'Alpha'],
        new FilterSchema(filters: [], sorts: []),
        'values must be a list',
    ],
    'non-string set scalar' => [
        new FilterDefinition('name', 'name', operators: [FilterOperator::In]),
        FilterOperator::In,
        1,
        new FilterSchema(filters: [], sorts: []),
        'list',
    ],
    'empty set' => [
        new FilterDefinition('name', 'name', operators: [FilterOperator::In]),
        FilterOperator::In,
        [],
        new FilterSchema(filters: [], sorts: []),
        'at least one value',
    ],
    'set complexity' => [
        new FilterDefinition('name', 'name', operators: [FilterOperator::In]),
        FilterOperator::In,
        ['a', 'b'],
        new FilterSchema(filters: [], sorts: [], maximumValuesPerFilter: 1),
        'value complexity',
    ],
    'invalid enum' => [
        new FilterDefinition('status', 'status', FilterValueType::Enum, enumValues: ['active']),
        FilterOperator::Equals,
        'draft',
        new FilterSchema(filters: [], sorts: []),
        'invalid value',
    ],
    'non-string value' => [
        new FilterDefinition('name', 'name'),
        FilterOperator::Equals,
        1,
        new FilterSchema(filters: [], sorts: []),
        'String filter value is invalid',
    ],
    'integer overflow' => [
        new FilterDefinition('price', 'price', FilterValueType::Integer),
        FilterOperator::Equals,
        '999999999999999999999999',
        new FilterSchema(filters: [], sorts: []),
        'outside the supported range',
    ],
]);

it('normalizes native dates, backed enum values, and consumer string projections', function (): void {
    $normalizer = app(FilterCriterionNormalizer::class);
    $schema = new FilterSchema(filters: [], sorts: []);
    $dateDefinition = new FilterDefinition('created', 'created_at', FilterValueType::Date);
    $dateTimeDefinition = new FilterDefinition('occurred', 'occurred_at', FilterValueType::DateTime);
    $enumDefinition = new FilterDefinition(
        'operator',
        'operator',
        FilterValueType::Enum,
        enumValues: ['equals'],
    );
    $stringDefinition = new FilterDefinition('name', 'name');
    $stringable = new class implements Stringable
    {
        public function __toString(): string
        {
            return ' Alpha ';
        }
    };

    $date = $normalizer->normalize(
        ['alias' => 'created', 'operator' => FilterOperator::Equals, 'value' => '2026-01-01'],
        $dateDefinition,
        $schema,
    );
    $dateTime = $normalizer->normalize(
        ['alias' => 'occurred', 'operator' => FilterOperator::Equals, 'value' => '2026-01-01T12:00:00+02:00'],
        $dateTimeDefinition,
        $schema,
    );
    $enum = $normalizer->normalize(
        ['alias' => 'operator', 'operator' => FilterOperator::Equals, 'value' => FilterOperator::Equals->value],
        $enumDefinition,
        $schema,
    );
    $string = $normalizer->normalize(
        ['alias' => 'name', 'operator' => FilterOperator::Equals, 'value' => (string) $stringable],
        $stringDefinition,
        $schema,
    );

    expect($date['value'])->toBe('2026-01-01')
        ->and($dateTime['value'])->toBeInstanceOf(CarbonImmutable::class)
        ->and($dateTime['value']->toIso8601String())->toBe('2026-01-01T10:00:00+00:00')
        ->and($enum['value'])->toBe('equals')
        ->and($string['value'])->toBe('Alpha');
});

it('never echoes raw untrusted input in validation errors or public context', function (Closure $trigger, string $expectedPath, string $rawInput): void {
    try {
        $trigger();
        $this->fail('Expected FilterableException for invalid client input.');
    } catch (FilterableException $exception) {
        $validation = $exception->toValidationException();
        $errors = $validation->errors();

        expect($exception->suggestedStatus())->toBe(422)
            ->and($exception->path)->toBe($expectedPath)
            ->and($exception->publicContext())->toBe(['path' => $expectedPath])
            ->and($exception->getMessage())->not->toContain($rawInput)
            ->and($validation->status)->toBe(422)
            ->and(array_keys($errors))->toBe([$expectedPath]);

        foreach ($errors as $field => $messages) {
            expect((string) $field)->not->toContain($rawInput);
            foreach ($messages as $message) {
                expect($message)->not->toContain($rawInput);
            }
        }
    }
})->with([
    'unknown native filter alias' => [
        static function (): void {
            $schema = new FilterSchema([new FilterDefinition('name', 'name')], []);
            (new FilterCriterionNormalizer)->filters([
                ['alias' => '<script>alert(1)</script>', 'operator' => FilterOperator::Equals, 'value' => 'x'],
            ], $schema);
        },
        'filter',
        '<script>alert(1)</script>',
    ],
    'mismatched normalize filter alias' => [
        static function (): void {
            $definition = new FilterDefinition('name', 'name');
            $schema = new FilterSchema([$definition], []);
            (new FilterCriterionNormalizer)->normalize(
                ['alias' => 'secret_column', 'operator' => FilterOperator::Equals, 'value' => 'x'],
                $definition,
                $schema,
            );
        },
        'filter',
        'secret_column',
    ],
    'unknown native sort alias' => [
        static function (): void {
            $schema = new FilterSchema([], [new SortDefinition('name', 'name')]);
            (new FilterCriterionNormalizer)->sorts([
                ['alias' => 'password_hash;drop', 'direction' => 'asc'],
            ], $schema);
        },
        'sort',
        'password_hash;drop',
    ],
    'unsupported operator value' => [
        static function (): void {
            $schema = new FilterSchema([new FilterDefinition('name', 'name')], []);
            (new FilterCriterionNormalizer)->filters([
                ['alias' => 'name', 'operator' => 'drop_table_payload', 'value' => 'x'],
            ], $schema);
        },
        'filter.name.operator',
        'drop_table_payload',
    ],
    'invalid enum value' => [
        static function (): void {
            $schema = new FilterSchema([new FilterDefinition('status', 'status', FilterValueType::Enum, enumValues: ['active'])], []);
            (new FilterCriterionNormalizer)->filters([
                ['alias' => 'status', 'operator' => FilterOperator::Equals, 'value' => '<img src=x onerror=1>'],
            ], $schema);
        },
        'filter.status.value',
        '<img src=x onerror=1>',
    ],
    'invalid sort direction' => [
        static function (): void {
            $schema = new FilterSchema([], [new SortDefinition('name', 'name')]);
            (new FilterCriterionNormalizer)->sorts([
                ['alias' => 'name', 'direction' => 'SIDEWAYS_RAW_INPUT'],
            ], $schema);
        },
        'sort',
        'SIDEWAYS_RAW_INPUT',
    ],
    'unknown flat filter parameter' => [
        static function (): void {
            $schema = new FilterSchema([new FilterDefinition('name', 'name')], []);
            (new RequestParamsAdapter(new FilterCriterionNormalizer))
                ->parse(['<raw_param>' => 'value'], $schema);
        },
        'filter',
        '<raw_param>',
    ],
    'unknown flat sort alias' => [
        static function (): void {
            $schema = new FilterSchema([], [new SortDefinition('name', 'name')]);
            (new RequestParamsAdapter(new FilterCriterionNormalizer))
                ->parse(['sort' => '<raw_sort>:asc'], $schema);
        },
        'sort',
        '<raw_sort>',
    ],
]);

it('sanitizes unsafe consumer-supplied paths and unknown-alias messages in public context and validation errors', function (
    FilterableException $exception,
    string $expectedPath,
    string $rawInput,
): void {
    $validation = $exception->toValidationException();
    $errors = $validation->errors();

    expect($exception->suggestedStatus())->toBe(422)
        ->and($exception->publicContext())->toBe(['path' => $expectedPath])
        ->and($validation->status)->toBe(422)
        ->and(array_keys($errors))->toBe([$expectedPath]);

    foreach ($errors as $field => $messages) {
        expect((string) $field)->not->toContain($rawInput);
        foreach ($messages as $message) {
            expect($message)->not->toContain($rawInput);
        }
    }
})->with([
    'unknown filter alias with raw input' => [
        new FilterableException('Unknown filter alias [<raw_alias>].', 'unknown_filter_alias', 'filter.<raw_alias>'),
        'filter',
        '<raw_alias>',
    ],
    'unknown sort alias with raw input' => [
        new FilterableException('Unknown sort alias [<raw_sort>].', 'unknown_sort_alias', 'sort.<raw_sort>'),
        'sort',
        '<raw_sort>',
    ],
    'unsafe filter path' => [
        new FilterableException('Invalid filter value.', 'invalid_filter_value', 'filter.<script>alert(1)</script>.value'),
        'filter',
        '<script>alert(1)</script>',
    ],
    'unsafe sort path' => [
        new FilterableException('Invalid sort direction.', 'invalid_sort_direction', 'sort.<script>alert(1)</script>'),
        'sort',
        '<script>alert(1)</script>',
    ],
]);

it('classifies schema and server configuration bugs as 500 errors and refuses 422 conversion', function (Closure $trigger, string $expectedCode): void {
    try {
        $trigger();
        $this->fail('Expected FilterableException for schema bug.');
    } catch (FilterableException $exception) {
        expect($exception->errorCode)->toBe($expectedCode)
            ->and($exception->suggestedStatus())->toBe(500)
            ->and($exception->publicContext())->toBe([])
            ->and(fn () => $exception->toValidationException())->toThrow(LogicException::class);
    }
})->with([
    'invalid filter alias' => [
        fn (): FilterDefinition => new FilterDefinition('bad alias', 'name'),
        'invalid_filter_alias',
    ],
    'invalid filter column' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name;drop'),
        'invalid_filter_column',
    ],
    'invalid integer range' => [
        fn (): FilterDefinition => new FilterDefinition('price', 'price', FilterValueType::Integer, minimum: 10, maximum: 5),
        'invalid_filter_schema',
    ],
    'incompatible filter options' => [
        fn (): FilterDefinition => new FilterDefinition('day', 'day', FilterValueType::String, calendarDate: true),
        'invalid_filter_schema',
    ],
    'empty filter operators' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', operators: []),
        'invalid_filter_operators',
    ],
    'duplicate filter operator' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', operators: [FilterOperator::Equals, FilterOperator::Equals]),
        'duplicate_filter_operator',
    ],
    'missing enum values' => [
        fn (): FilterDefinition => new FilterDefinition('status', 'status', FilterValueType::Enum),
        'missing_enum_values',
    ],
    'unexpected enum values' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', enumValues: ['a']),
        'unexpected_enum_values',
    ],
    'invalid enum values' => [
        fn (): FilterDefinition => new FilterDefinition('status', 'status', FilterValueType::Enum, enumValues: ['']),
        'invalid_enum_values',
    ],
    'duplicate enum value' => [
        fn (): FilterDefinition => new FilterDefinition('status', 'status', FilterValueType::Enum, enumValues: ['a', 'a']),
        'duplicate_enum_value',
    ],
    'incompatible operator' => [
        fn (): FilterDefinition => new FilterDefinition('active', 'active', FilterValueType::Boolean, [FilterOperator::Contains]),
        'incompatible_filter_operator',
    ],
    'non-nullable null operator' => [
        fn (): FilterDefinition => new FilterDefinition('name', 'name', operators: [FilterOperator::IsNull]),
        'non_nullable_filter_operator',
    ],
    'invalid sort alias' => [
        fn (): SortDefinition => new SortDefinition('bad sort', 'name'),
        'invalid_sort_alias',
    ],
    'invalid sort column' => [
        fn (): SortDefinition => new SortDefinition('author', 'author.name'),
        'invalid_sort_column',
    ],
    'invalid maximum filters' => [
        fn (): FilterSchema => new FilterSchema([], [], maximumFilters: 0),
        'invalid_maximum_filters',
    ],
    'invalid maximum sorts' => [
        fn (): FilterSchema => new FilterSchema([], [], maximumSorts: 0),
        'invalid_maximum_sorts',
    ],
    'invalid maximum filter values' => [
        fn (): FilterSchema => new FilterSchema([], [], maximumValuesPerFilter: 0),
        'invalid_maximum_filter_values',
    ],
    'invalid maximum string length' => [
        fn (): FilterSchema => new FilterSchema([], [], maximumStringLength: 0),
        'invalid_maximum_string_length',
    ],
    'unknown default sort' => [
        fn (): FilterSchema => new FilterSchema([], [new SortDefinition('name', 'name')], defaultSorts: ['missing']),
        'unknown_default_sort',
    ],
    'duplicate default sort' => [
        fn (): FilterSchema => new FilterSchema([], [new SortDefinition('name', 'name')], defaultSorts: ['name', '-name']),
        'duplicate_default_sort',
    ],
    'excess default sorts' => [
        fn (): FilterSchema => new FilterSchema([], [new SortDefinition('name', 'name'), new SortDefinition('id', 'id')], defaultSorts: ['name', 'id'], maximumSorts: 1),
        'invalid_default_sort',
    ],
    'unknown tie-breaker sort' => [
        fn (): FilterSchema => new FilterSchema([], [new SortDefinition('name', 'name')], tieBreakerSort: 'id'),
        'unknown_tie_breaker_sort',
    ],
    'duplicate filter alias' => [
        fn (): FilterSchema => new FilterSchema([new FilterDefinition('name', 'name'), new FilterDefinition('name', 'other')], []),
        'duplicate_filter_alias',
    ],
    'duplicate sort alias' => [
        fn (): FilterSchema => new FilterSchema([], [new SortDefinition('name', 'name'), new SortDefinition('name', 'other')]),
        'duplicate_sort_alias',
    ],
    'invalid model method handler name' => [
        fn (): ModelMethodHandler => new ModelMethodHandler('invalidMethod'),
        'invalid_filter_handler',
    ],
    'reserved flat sort filter alias' => [
        static function (): void {
            $schema = new FilterSchema([new FilterDefinition('sort', 'name')], []);
            (new RequestParamsAdapter(new FilterCriterionNormalizer))->parse([], $schema);
        },
        'invalid_filter_schema',
    ],
]);

it('classifies every response code consistently between 422 client validation and 500 server errors', function (): void {
    $serverCodes = [
        'unknown_tie_breaker_sort',
        'invalid_maximum_filters',
        'invalid_maximum_sorts',
        'invalid_maximum_filter_values',
        'invalid_maximum_string_length',
        'unknown_default_sort',
        'invalid_filter_schema',
        'invalid_filter_handler',
        'invalid_filter_transform',
        'invalid_default_sort',
        'invalid_sort_alias',
        'invalid_sort_column',
        'invalid_filter_alias',
        'invalid_filter_column',
        'invalid_filter_operators',
        'invalid_enum_values',
        'duplicate_filter_operator',
        'missing_enum_values',
        'unexpected_enum_values',
        'duplicate_enum_value',
        'incompatible_filter_operator',
        'non_nullable_filter_operator',
        'unsafe_wrapped_filter_column',
        'duplicate_default_sort',
        'duplicate_filter_alias',
        'duplicate_sort_alias',
    ];

    foreach (FilterableResponseCode::cases() as $case) {
        $exception = FilterableException::because($case, 'Diagnostic message.', 'filter');

        if (in_array($case->value, $serverCodes, true)) {
            expect($exception->suggestedStatus())->toBe(500, $case->value)
                ->and($exception->publicContext())->toBe([], $case->value)
                ->and(fn () => $exception->toValidationException())->toThrow(LogicException::class);
        } else {
            $validation = $exception->toValidationException();
            expect($exception->suggestedStatus())->toBe(422, $case->value)
                ->and($exception->publicContext())->toHaveKey('path')
                ->and($validation->status)->toBe(422);
        }
    }
});

it('counts UTF-8 characters rather than raw bytes in flat filter and sort complexity guards', function (): void {
    $schema = new FilterSchema(
        filters: [
            new FilterDefinition(
                alias: 'label',
                column: 'label',
                type: FilterValueType::String,
                operators: [FilterOperator::In],
            ),
        ],
        sorts: [
            new SortDefinition('name', 'name'),
        ],
        maximumSorts: 1,
        maximumValuesPerFilter: 2,
        maximumStringLength: 10,
    );

    // 2 values of 10 4-byte UTF-8 characters each = 21 characters (<= 2 * (2*10 + 3) = 46 chars),
    // but 81 raw bytes (> 46 bytes), which previously triggered a false complexity rejection.
    $itemA = str_repeat('😀', 10);
    $itemB = str_repeat('🎉', 10);
    $csv = "{$itemA},{$itemB}";

    $adapter = new RequestParamsAdapter(new FilterCriterionNormalizer);
    $input = $adapter->parse([
        'label' => $csv,
        'label_operator' => 'in',
        'sort' => 'name:desc',
    ], $schema);

    expect($input->filters)->toBe([
        ['alias' => 'label', 'operator' => FilterOperator::In, 'value' => [$itemA, $itemB]],
    ])->and($input->sorts)->toBe([
        ['alias' => 'name', 'direction' => 'desc'],
    ]);

    // A sort string whose character length exceeds maximumSorts * (maximumStringLength + 6) = 16 still fails.
    expect(fn () => $adapter->parse(['sort' => str_repeat('😀', 17)], $schema))
        ->toThrow(FilterableException::class);
});
