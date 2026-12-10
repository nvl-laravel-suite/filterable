# Changelog


All notable changes to `nvl/filterable` are documented here.

## [Unreleased]

## [8.0.1] - 2026-12-10

<!-- NVL GENERATED CHANGES START -->
### Changed

- harden all 26 packages, sync v8 docs and Boost skills for production
<!-- NVL GENERATED CHANGES END -->

## [8.0.0] - 2026-12-09

### Breaking Changes

- Advance to NVL Light family 8.0.0 and remove multi-tenant `nvl/ownership` isolation, adoption adapters, and `HasOwnership` model coupling.

## [7.4.1] - 2026-12-07

### Fixed

- Unknown filter and sort aliases no longer echo raw untrusted input in `FilterableException` messages, `path`, `publicContext()` or `toValidationException()` payloads; unknown aliases report under `filter` and `sort`, and unsafe paths fall back safely.
- Schema, definition, handler, transform and unsafe-column `FilterableException` failures now report `suggestedStatus()` `500` with empty `publicContext()`, and `toValidationException()` throws `LogicException` on 5xx failures instead of downgrading server/developer configuration bugs into HTTP 422 responses. Excess `defaultSorts` in `FilterSchema` now uses `invalid_default_sort` (500), and declaring a reserved `sort` filter alias on a schema passed to `RequestParamsAdapter::parse()` fails immediately with `invalid_filter_schema` (500).
- Updated README, UPGRADING and packaged `nvl-filterable` skill docs to match actual PHP behavior (character-based `maximumStringLength`, `SortDirection` support, finite float decimal formatting, storage-aware PostgreSQL date-time bindings, `nvl/core:^7.1`, and 422 vs 500 error classification).

<!-- NVL GENERATED CHANGES START -->
### Changed

- Wave 4 correctness, security, and skill fixes across 8 packages
<!-- NVL GENERATED CHANGES END -->

## [7.4.0] - 2026-11-17

### Fixed

- PostgreSQL date-time filter bindings look up the column's storage type by its exact name, so `"Occurred_At"` and `occurred_at` no longer resolve to each other's type, and the cached type is keyed by the connection's table prefix as well as the table and column.
- Date-time filters on a model with a custom `$dateFormat` (for example `U` integer timestamps or `Y-m-d\TH:i:sP` text) bind values in that format instead of `Y-m-d H:i:s`, so they match the stored values; on PostgreSQL, numeric and other non-temporal columns also receive the model format instead of an offset instant they cannot parse.
- PostgreSQL column storage types resolve the relation exactly as the query does through the session search path (`to_regclass`), instead of only the first schema of that path, and the cache is keyed by the connection's configured search path, so tenants on different schemas no longer share a stale type.

<!-- NVL GENERATED CHANGES START -->
### Changed

- consumer-audit fixes across the suite, UTC timestamps, core/forms release ordering
<!-- NVL GENERATED CHANGES END -->

## [7.3.0] - 2026-11-17

### Fixed

- Choose PostgreSQL date-time filter bindings from the column's storage type instead of the model date format: `timestamptz`, `timestamp` and `date` columns bind the UTC instant with its offset even under an offset-free microsecond format such as `Y-m-d H:i:s.u`, so they no longer depend on the session time zone, while text columns bind the declared model format. Column types are looked up once and cached per connection, table and column.

<!-- NVL GENERATED CHANGES START -->
### Changed

- native-only fixtures, storage-aware PostgreSQL filters, core 7.3 floors
<!-- NVL GENERATED CHANGES END -->

## [7.2.0] - 2026-11-17

### Fixed

- Bind date-time filter instants with their UTC offset on PostgreSQL (`Y-m-d H:i:s.uP`), so `timestamptz` columns match the same instant regardless of the session time zone, including the repeated DST hour. SQLite bindings and models whose date format declares microseconds keep their existing format.

<!-- NVL GENERATED CHANGES START -->
### Changed

- implement the Final spec audit for one release
<!-- NVL GENERATED CHANGES END -->

## [7.1.0] - 2026-11-16

### Highlights

- Adapt flat request parameters to declared filters, support model method callbacks, and preserve query predicates while applying text filters.

<!-- NVL GENERATED CHANGES START -->
### Changed

- close NVL consumer adoption and portability gaps
- require Core 7.1 for packages using the text matcher
- Merge pull request #21 from nicolasvlachos/codex/consumer-postgresql-validation
<!-- NVL GENERATED CHANGES END -->

## [7.0.4] - 2026-11-13

### Fixed

- Accept safely schema-qualified PostgreSQL columns when substring filters qualify a joined model query.

<!-- NVL GENERATED CHANGES START -->
### Changed

- close package transaction, event and query parity gaps
<!-- NVL GENERATED CHANGES END -->

## [7.0.3] - 2026-11-13

### Fixed

- Qualify filtered and sorted columns consistently across joined queries and harden scalar and list criterion normalization.

<!-- NVL GENERATED CHANGES START -->
### Changed

- harden package runtime safety, PostgreSQL portability and test performance
<!-- NVL GENERATED CHANGES END -->

## [7.0.2] - 2026-11-11

### Fixed

- `maximumStringLength` now counts characters instead of bytes, so multibyte values such as Cyrillic text are no longer rejected at half the configured limit.
- String filter values that are not valid UTF-8 or contain a NUL byte, and dates or date-times outside years 0001–9999, are rejected as invalid filter values instead of reaching the database, where PostgreSQL answered them with a query error.
- `FilterDefinition` accepts optional `minimum`/`maximum` bounds for integer filters, so a value outside a 32-bit column's range is rejected as `invalid_integer_filter_value` instead of failing the PostgreSQL query.
- Native sorts accept a `SortDirection` case as well as `asc`/`desc`; the normalizer now validates directions through the enum.
- A normalized criterion or sort without a schema definition now fails loudly instead of being skipped silently.

<!-- NVL GENERATED CHANGES START -->
### Changed

- correct filter input handling without mbstring
<!-- NVL GENERATED CHANGES END -->

## [7.0.1] - 2026-11-05

### Fixed

- Preserve fractional date-time precision in native scalar, set and range query bindings while retaining caller predicates and normalized Carbon values for custom handlers.

<!-- NVL GENERATED CHANGES START -->
### Changed

- preserve fractional date-time bindings
<!-- NVL GENERATED CHANGES END -->

## [7.0.0] - 2026-11-03

- Adopt the reviewed NVL 7 family for PHP 8.4+ and Laravel 13, with compatible required and optional NVL peers. Review the package upgrade guide before deployment.

### Changed

- Align NVL peers and consumer contracts on the coordinated 7.x line. Review [UPGRADING.md](UPGRADING.md) for adoption and application-owned integration requirements.

## [6.0.0] - 2026-10-20

### Changed

- Keep filtering independent of the enforcement runtime and preserve mandatory canonical owner predicates when composing filters. Do not allow caller OR conditions or relation filters to widen isolation.
- Align required/development NVL peers on `^6.0`, optional peer conflicts on major 6, and `dev-main` on `6.x-dev`. Review [UPGRADING.md](UPGRADING.md) before rollout.

## [5.0.1] - 2026-10-08

### Changed

- Correct published-family verification and adoption guidance for local Dagger CI; runtime contracts are unchanged.


## [5.0.0] - 2026-10-08

### Changed

- The existing model scope now resolves EloquentFilterApplierContract. Its singleton default resolves the native concrete through the supplied container; parsing/schema APIs remain direct. Document contract substitution and truthful host fixtures in Testing your app.
- Classify the supported consumer PHP surface with explicit source annotations and restrict package model handles to declared identity and in-memory read fields; preserve existing workflow behavior and concrete signatures.
- Adopt lockstep major 5 with required and development NVL peer floors of `^5.0`.
- Keep filtering behavior unchanged; adopt canonical configuration and the lockstep major.
- Review [UPGRADING.md](UPGRADING.md) before adopting the new names and infrastructure boundaries.

## [2.2.1] - 2026-09-26

### Documentation

- Clarify public support, contribution, and private security reporting paths.

## [2.2.0] - 2026-09-25

### Changed

- Prepare `nvl/filterable` for independent Composer and Git publication; require `nvl/core` for shared Support and Data services.

## [2.0.1] - 2026-09-22

### Fixed

- Group custom handler predicates so ordinary `orWhere` clauses preserve
  constraints already applied by the caller.

## [2.0.0] - 2026-08-29

### Changed

- Declared Laravel 13 and `nvl/data` 2.x compatibility while preserving typed
  `FilterSet` contracts as the explicit Suite 2.0 consumer-query boundary.

## [1.0.7] - 2026-08-22

### Changed

- Aligned the documented runtime requirement with the PHP 8.4+ package
  baseline.

## [1.0.5] - 2026-08-12

### Changed

- Corrected the historical v1.0.0 release date and classified its already
  shipped filtering work under that stable release.

## [1.0.0] - 2026-08-08

- Added typed, pure `FilterSet` contracts and an isolated HTTP adapter.
- Added allowlisted filter and sort definitions with bounded relation complexity.
- Added portable scalar, set, range, null, date, and date-time semantics.
- Removed implicit request parsing and faceted-search claims.
- Replaced ambiguous `not` semantics with `not_equals` and `not_contains`.
- Added strict query-object parsing, strict scalar/date normalization, and literal wildcard escaping.
- Added sort, set-value, and string-length complexity limits plus duplicate-sort rejection.
- Added stable exception codes and paths with an HTTP-safe 422 adapter.
- Added enum-backed sort directions, deterministic tie-breaker sorting, and indexed schema lookups.
- Added schema-time identifier, operator/type, nullability, and enum validation.
- Split value normalization from Eloquent predicate application and normalized custom-handler criteria.
- Added generated TypeScript value unions and sort directions.
- Added SQLite and PostgreSQL package coverage in CI.
