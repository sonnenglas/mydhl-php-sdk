<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\ReferenceDataResult;
use Sonnenglas\MyDHL\ValueObjects\ReferenceDataSet;

final class ReferenceDataResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): ReferenceDataResult
    {
        $referenceData = $this->response['referenceData'] ?? null;

        $datasets = [];
        if (is_array($referenceData)) {
            foreach ($referenceData as $dataset) {
                if (!is_array($dataset)) {
                    continue;
                }
                /** @var array<string, mixed> $dataset */
                $datasets[] = self::parseDataset($dataset);
            }
        }

        return new ReferenceDataResult(
            datasets: $datasets,
            warnings: self::parseWarnings($this->response['warnings'] ?? null),
            raw: $this->response,
        );
    }

    /**
     * @param array<string, mixed> $dataset
     */
    private static function parseDataset(array $dataset): ReferenceDataSet
    {
        $rows = [];
        $data = $dataset['data'] ?? null;

        if (is_array($data)) {
            foreach ($data as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $rows[] = self::parseRow($row);
            }
        }

        $captions = $dataset['dataSetCaptions'] ?? null;

        return new ReferenceDataSet(
            datasetName: isset($dataset['datasetName']) ? Cast::string($dataset['datasetName']) : '',
            rows: $rows,
            dataSetCaptions: is_string($captions) ? $captions : null,
            raw: $dataset,
        );
    }

    /**
     * DHL sends a row as a list of `{attribute, value}` pairs; flatten it into
     * a plain map so callers can address fields by name.
     *
     * @param array<mixed> $row
     * @return array<string, string>
     */
    private static function parseRow(array $row): array
    {
        $result = [];
        foreach ($row as $pair) {
            if (!is_array($pair) || !isset($pair['attribute'], $pair['value'])) {
                continue;
            }

            $attribute = $pair['attribute'];
            $value = $pair['value'];
            if (is_array($attribute) || is_array($value)) {
                continue;
            }

            $result[Cast::string($attribute)] = Cast::string($value);
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private static function parseWarnings(mixed $warnings): array
    {
        if (!is_array($warnings)) {
            return [];
        }

        $result = [];
        foreach ($warnings as $warning) {
            if (is_string($warning)) {
                $result[] = $warning;
            }
        }

        return $result;
    }
}
