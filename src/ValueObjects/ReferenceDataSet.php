<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * One dataset returned by `GET /reference-data`.
 *
 * DHL ships every row as a list of `{attribute, value}` pairs rather than a
 * plain object, and the attributes differ per dataset — so rows stay generic
 * maps here instead of being forced into a per-dataset value object.
 */
final class ReferenceDataSet
{
    /**
     * @param list<array<string, string>> $rows Each row flattened from DHL's attribute/value pairs.
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly string $datasetName,
        public readonly array $rows,
        public readonly ?string $dataSetCaptions = null,
        public readonly array $raw = [],
    ) {
    }

    public function count(): int
    {
        return count($this->rows);
    }

    /**
     * Values of one attribute across all rows, e.g. every `countryCode`.
     *
     * @return list<string>
     */
    public function column(string $attribute): array
    {
        $values = [];
        foreach ($this->rows as $row) {
            if (isset($row[$attribute])) {
                $values[] = $row[$attribute];
            }
        }

        return $values;
    }

    /**
     * First row whose `$attribute` equals `$value`, or null.
     *
     * @return array<string, string>|null
     */
    public function findRow(string $attribute, string $value): ?array
    {
        foreach ($this->rows as $row) {
            if (($row[$attribute] ?? null) === $value) {
                return $row;
            }
        }

        return null;
    }
}
