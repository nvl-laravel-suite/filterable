<?php

declare(strict_types=1);

namespace Nvl\Filterable\Exceptions;

use Exception;
use Illuminate\Validation\ValidationException;
use LogicException;
use Nvl\Filterable\Enums\FilterableResponseCode;
use Nvl\Support\Contracts\RespondableException;
use Nvl\Support\Exceptions\ExceptionResponse;
use Nvl\Support\Traits\InteractsWithPackageFailure;
use Throwable;

/**
 * @api
 * Raised when a filter contract or value is invalid.
 */
final class FilterableException extends Exception implements RespondableException
{
    use InteractsWithPackageFailure;

    /** Preserve the explicit legacy machine code supplied by the consumer. */
    public function responseCode(): string
    {
        return $this->errorCode;
    }

    /** Resolve enum-backed presentation or a safe legacy fallback. */
    protected function exceptionResponse(): ExceptionResponse
    {
        $code = FilterableResponseCode::tryFrom($this->errorCode) ?? FilterableResponseCode::OperationFailed;
        $status = $this->statusFor($code);

        return new ExceptionResponse(
            'filterable',
            $code,
            $status,
            $status >= 500 ? [] : ['path' => $this->publicPath($code)],
        );
    }

    /** Create a new failure using a declared package code. */
    public static function because(FilterableResponseCode $code, string $diagnosticMessage, string $path = 'filter', ?Throwable $previous = null): self
    {
        return new self($diagnosticMessage, $code->value, $path, $previous);
    }

    /**
     * Create a filter contract exception with machine-readable context.
     */
    public function __construct(
        string $message,
        public readonly string $errorCode = 'invalid_filter',
        public readonly string $path = 'filter',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }

    /**
     * Convert an HTTP-boundary client-input failure into Laravel's standard 422 response.
     *
     * Schema, handler, transform and server-invariant failures (5xx) are never downgraded to 422.
     */
    public function toValidationException(): ValidationException
    {
        $code = FilterableResponseCode::tryFrom($this->errorCode) ?? FilterableResponseCode::OperationFailed;

        if ($this->statusFor($code) >= 500) {
            throw new LogicException(
                'Filter schema and server configuration failures cannot be converted to a 422 validation exception.',
                previous: $this,
            );
        }

        return ValidationException::withMessages([
            $this->publicPath($code) => [$this->validationMessage($code)],
        ]);
    }

    /**
     * Separate developer/schema configuration failures (500) from client input failures (422).
     */
    private function statusFor(FilterableResponseCode $code): int
    {
        return match ($code) {
            FilterableResponseCode::UnknownTieBreakerSort,
            FilterableResponseCode::InvalidMaximumFilters,
            FilterableResponseCode::InvalidMaximumSorts,
            FilterableResponseCode::InvalidMaximumFilterValues,
            FilterableResponseCode::InvalidMaximumStringLength,
            FilterableResponseCode::UnknownDefaultSort,
            FilterableResponseCode::InvalidFilterSchema,
            FilterableResponseCode::InvalidFilterHandler,
            FilterableResponseCode::InvalidFilterTransform,
            FilterableResponseCode::InvalidDefaultSort,
            FilterableResponseCode::InvalidSortAlias,
            FilterableResponseCode::InvalidSortColumn,
            FilterableResponseCode::InvalidFilterAlias,
            FilterableResponseCode::InvalidFilterColumn,
            FilterableResponseCode::InvalidFilterOperators,
            FilterableResponseCode::InvalidEnumValues,
            FilterableResponseCode::DuplicateFilterOperator,
            FilterableResponseCode::MissingEnumValues,
            FilterableResponseCode::UnexpectedEnumValues,
            FilterableResponseCode::DuplicateEnumValue,
            FilterableResponseCode::IncompatibleFilterOperator,
            FilterableResponseCode::NonNullableFilterOperator,
            FilterableResponseCode::UnsafeWrappedFilterColumn,
            FilterableResponseCode::DuplicateDefaultSort,
            FilterableResponseCode::DuplicateFilterAlias,
            FilterableResponseCode::DuplicateSortAlias => 500,

            FilterableResponseCode::OperationFailed,
            FilterableResponseCode::InvalidFilter,
            FilterableResponseCode::InvalidBetweenArity,
            FilterableResponseCode::InvalidFilterValueShape,
            FilterableResponseCode::InvalidFilterValue,
            FilterableResponseCode::InvalidBooleanFilterValue,
            FilterableResponseCode::InvalidIntegerFilterValue,
            FilterableResponseCode::InvalidDecimalFilterValue,
            FilterableResponseCode::InvalidStringFilterValue,
            FilterableResponseCode::InvalidEnumFilterValue,
            FilterableResponseCode::InvalidDateFilterValue,
            FilterableResponseCode::InvalidDateTimeFilterValue,
            FilterableResponseCode::UnknownFilterAlias,
            FilterableResponseCode::UnknownSortAlias,
            FilterableResponseCode::InvalidFilterShape,
            FilterableResponseCode::UnsupportedFilterOperator,
            FilterableResponseCode::InvalidSortShape,
            FilterableResponseCode::InvalidSortDirection,
            FilterableResponseCode::FilterComplexityExceeded,
            FilterableResponseCode::DisallowedFilterOperator,
            FilterableResponseCode::UnexpectedFilterValue,
            FilterableResponseCode::MissingFilterValue,
            FilterableResponseCode::SortComplexityExceeded,
            FilterableResponseCode::DuplicateSort,
            FilterableResponseCode::FilterValueComplexityExceeded,
            FilterableResponseCode::FilterStringTooLong,
            FilterableResponseCode::EmptyStringFilterValue => 422,
        };
    }

    /**
     * Return a safe field path without echoing untrusted request input.
     */
    private function publicPath(FilterableResponseCode $code): string
    {
        if ($code === FilterableResponseCode::UnknownFilterAlias) {
            return 'filter';
        }

        if ($code === FilterableResponseCode::UnknownSortAlias) {
            return 'sort';
        }

        if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*(?:\.[A-Za-z][A-Za-z0-9_-]*)*$/D', $this->path) === 1) {
            return $this->path;
        }

        return str_starts_with($this->path, 'sort') ? 'sort' : 'filter';
    }

    /**
     * Return a safe validation message without echoing untrusted request aliases.
     */
    private function validationMessage(FilterableResponseCode $code): string
    {
        return match ($code) {
            FilterableResponseCode::UnknownFilterAlias => 'Unknown filter alias.',
            FilterableResponseCode::UnknownSortAlias => 'Unknown sort alias.',
            default => $this->getMessage(),
        };
    }
}
