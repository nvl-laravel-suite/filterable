# Upgrading NVL Filterable

## 8.0.0: NVL Light family 8, validation error sanitization and 500 schema error classification

Upgrade the selected NVL dependency closure together to `^8.0`.

- Unknown filter and sort aliases no longer echo raw untrusted input in exception messages, `path`, `publicContext()` or `ValidationException` error keys and messages; they report under `filter` and `sort`. Consumers that asserted `filter.<unknown>` keys should assert `filter` instead.
- Schema, definition, handler, transform and unsafe-column `FilterableException` failures now report `suggestedStatus()` `500` with empty `publicContext()`, and calling `toValidationException()` on a 5xx failure throws `LogicException` instead of downgrading a server bug into a 422 response.
- Excess `defaultSorts` in `FilterSchema` now uses error code `invalid_default_sort` (500) instead of `sort_complexity_exceeded`, and declaring a reserved `sort` filter alias on a schema passed to `RequestParamsAdapter::parse()` fails immediately with `invalid_filter_schema` (500) instead of `invalid_filter_shape`.

## 7.2–7.4: PostgreSQL and custom model date-time bindings

Date-time filter values are bound as `Y-m-d H:i:s.uP` UTC instants on PostgreSQL for native temporal columns (`timestamptz`, `timestamp` and `date`), so `timestamptz` columns match the requested instant even when the session time zone is not UTC, and `timestamp` columns ignore the offset and keep comparing UTC wall times. The storage type is resolved through the session search path (`to_regclass`) and cached per connection, configured search path, table prefix, table and exact column name. Non-temporal columns (text, numeric, integer, etc.) receive the model's declared `$dateFormat` on PostgreSQL and on other database drivers; a default format keeps fractional seconds. A consumer that asserted exact offset-free bindings on a native PostgreSQL date-time column should expect the `+00:00` suffix. SQLite bindings with the default format are unchanged.

## Native Light API

The package targets PHP 8.4, Laravel 13 and the coordinated NVL Light family (`^8.0`). Upgrade the selected dependency closure together.

Replace `apply($query, $filterSet, $schema)` with `apply($query, $schema, $filters, $sorts)`. Replace `applyFilterSet($set)` with `applyFilters($filters, $sorts)`. `FilterSet`, `FilterCriterion`, `SortCriterion` and `QueryFilterSetFactory` are retired without compatibility aliases. Remove package Data and TypeScript boot/generation assumptions.

Map each filter to `['alias' => 'price', 'operator' => 'gte', 'value' => 10]`; operators may also be `FilterOperator` cases. Map each sort to `['alias' => 'price', 'direction' => 'desc']`; directions may also be `SortDirection` cases. Both outer containers must be lists. Unknown entry keys fail closed. Null checks accept omitted value or explicit null; other operators require a value matching their declared type.

Move request query parsing and 422 response mapping into the consumer (or opt into `RequestParamsAdapter::parse()` for flat query endpoints with `.operator`/`_operator` companions, CSV sets/ranges, and sort maps or `alias:direction` strings). Split comma-separated sets before calling the applier directly; set/range values must be native scalar lists. Convert date objects, backed enum values and stringable values to the documented native representation. Preserve exact calendar/ISO-8601 validation. Native strict boolean, number, enum, date, string and complexity checks remain package-owned.

Custom handlers now receive a normalized array with `alias`, `operator` (`FilterOperator`) and `value` keys. Replace criterion property access with array access. Keep predicates bounded and parameterized; joins, selected columns and other query setup belong on the caller. Handlers execute inside a nested `where` group to preserve ordinary caller/related predicates. They remain trusted callbacks, so authorize the query before applying filters.

`EloquentFilterApplierContract` remains the substitution seam and the model scope resolves it. Real definitions, operator/value enums, schema validation, default sorts, tie-breakers, literal contains escaping and native exception context remain available. Canonical resource publication uses `nvl-filterable-skills` and `nvl-filterable-translations`.
