<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ValueObjects;

/**
 * Full response of `GET /reference-data`.
 *
 * Asking for `datasetName=all` returns many datasets in one call, so the result
 * is always a collection even when a single dataset was requested.
 */
final class ReferenceDataResult
{
    /**
     * @param list<ReferenceDataSet> $datasets
     * @param list<string> $warnings
     * @param array<string, mixed> $raw Raw API payload for fields not yet modelled.
     */
    public function __construct(
        public readonly array $datasets,
        public readonly array $warnings = [],
        public readonly array $raw = [],
    ) {
    }

    public function getDataset(string $datasetName): ?ReferenceDataSet
    {
        foreach ($this->datasets as $dataset) {
            if ($dataset->datasetName === $datasetName) {
                return $dataset;
            }
        }

        return null;
    }

    public function first(): ?ReferenceDataSet
    {
        return $this->datasets[0] ?? null;
    }
}
