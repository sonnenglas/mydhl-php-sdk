<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\ResponseParsers;

use Sonnenglas\MyDHL\Internal\Cast;
use Sonnenglas\MyDHL\ValueObjects\AllocatedIdentifier;

/**
 * Parses the `{identifiers: [...]}` payload of `GET /identifiers`.
 */
final class IdentifierResponseParser
{
    /**
     * @param array<string, mixed> $response
     */
    public function __construct(private readonly array $response)
    {
    }

    /**
     * @return list<AllocatedIdentifier>
     */
    public function parse(): array
    {
        $identifiers = $this->response['identifiers'] ?? [];
        if (!is_array($identifiers)) {
            return [];
        }

        $result = [];
        foreach ($identifiers as $identifier) {
            if (!is_array($identifier)) {
                continue;
            }
            /** @var array<string, mixed> $identifier */
            $result[] = new AllocatedIdentifier(
                typeCode: isset($identifier['typeCode']) ? Cast::string($identifier['typeCode'], 'typeCode') : '',
                identifiers: $this->parseList($identifier),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $identifier
     * @return list<string>
     */
    private function parseList(array $identifier): array
    {
        $list = $identifier['list'] ?? [];
        if (!is_array($list)) {
            return [];
        }

        $values = [];
        foreach ($list as $value) {
            if (is_string($value) || is_int($value)) {
                $values[] = (string) $value;
            }
        }

        return $values;
    }
}
