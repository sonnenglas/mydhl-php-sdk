<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\ValueObjects\EarlyShipmentScreeningResult;

final class EarlyShipmentScreeningResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    public function parse(): EarlyShipmentScreeningResult
    {
        $status = $this->response['status'] ?? null;

        return new EarlyShipmentScreeningResult(
            status: is_string($status) ? $status : '',
            warnings: self::parseWarnings($this->response['warnings'] ?? null),
            raw: $this->response,
        );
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
