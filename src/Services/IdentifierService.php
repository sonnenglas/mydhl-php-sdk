<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ResponseParsers\IdentifierResponseParser;
use Sonnenglas\MyDHL\ValueObjects\AllocatedIdentifier;

/**
 * `GET /identifiers` — allocates shipment/piece identifiers upfront, for DHL
 * Express Breakbulk and Loose Break Bulk shipments.
 *
 * The account has to be authorised by DHL Express for this service; otherwise
 * DHL answers with error 3501 and the client raises a ClientException.
 */
class IdentifierService
{
    private const IDENTIFIERS_URL = 'identifiers';

    /** Shipment identifier. */
    public const TYPE_SID = 'SID';

    /** Piece identifier. */
    public const TYPE_PID = 'PID';

    /** Alternative shipment identifier, 3 digits. */
    public const TYPE_ASID3 = 'ASID3';

    /** Alternative shipment identifier, 6 digits. */
    public const TYPE_ASID6 = 'ASID6';

    /** Alternative shipment identifier, 12 digits. */
    public const TYPE_ASID12 = 'ASID12';

    /** Alternative shipment identifier, 24 digits. */
    public const TYPE_ASID24 = 'ASID24';

    /** Handling unit identifier. */
    public const TYPE_HUID = 'HUID';

    public const TYPES = [
        self::TYPE_SID,
        self::TYPE_PID,
        self::TYPE_ASID3,
        self::TYPE_ASID6,
        self::TYPE_ASID12,
        self::TYPE_ASID24,
        self::TYPE_HUID,
    ];

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * @param string $type One of the TYPE_* constants.
     * @param int $size Number of identifiers to allocate.
     * @return list<AllocatedIdentifier>
     * @throws ClientException
     * @throws InvalidArgumentException
     */
    public function allocate(string $accountNumber, string $type, int $size = 1): array
    {
        if ($accountNumber === '') {
            throw new InvalidArgumentException('Account number must not be empty.');
        }

        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(
                'Identifier type must be one of: ' . implode(', ', self::TYPES) . ". Entered: {$type}",
            );
        }

        if ($size < 1) {
            throw new InvalidArgumentException("Size must be at least 1. Entered: {$size}");
        }

        $this->lastResponse = $this->client->get(self::IDENTIFIERS_URL, [
            'accountNumber' => $accountNumber,
            'type' => $type,
            'size' => (string) $size,
        ]);

        return (new IdentifierResponseParser($this->lastResponse))->parse();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
