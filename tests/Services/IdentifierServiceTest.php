<?php

declare(strict_types=1);

namespace Tests\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\Services\IdentifierService;
use Tests\TestCase;

final class IdentifierServiceTest extends TestCase
{
    public function testAllocatesIdentifiersOfTheRequestedType(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with(
                'identifiers',
                [
                    'accountNumber' => '123456789',
                    'type' => IdentifierService::TYPE_SID,
                    'size' => '3',
                ],
            )
            ->willReturn(self::loadJsonFixture('fixtures/identifiers.json'));

        $service = new IdentifierService($client);
        $identifiers = $service->allocate('123456789', IdentifierService::TYPE_SID, 3);

        self::assertCount(1, $identifiers);
        self::assertSame('SID', $identifiers[0]->typeCode);
        self::assertSame(3, $identifiers[0]->count());
        self::assertNotSame([], $service->getLastRawResponse());
    }

    public function testDefaultsToASingleIdentifier(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::once())
            ->method('get')
            ->with('identifiers', self::callback(
                static fn (array $query): bool => $query['size'] === '1',
            ))
            ->willReturn(['identifiers' => []]);

        (new IdentifierService($client))->allocate('123456789', IdentifierService::TYPE_PID);
    }

    /**
     * The type is an API enum; sending anything else earns a 400 that costs a
     * round trip and reads nothing like the actual mistake.
     */
    public function testRejectsATypeOutsideTheApiEnum(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Identifier type must be one of');

        (new IdentifierService($client))->allocate('123456789', 'WAYBILL');
    }

    public function testRejectsANonPositiveSize(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Size must be at least 1');

        (new IdentifierService($client))->allocate('123456789', IdentifierService::TYPE_SID, 0);
    }

    public function testRejectsAnEmptyAccountNumber(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects(self::never())->method('get');

        $this->expectException(InvalidArgumentException::class);

        (new IdentifierService($client))->allocate('', IdentifierService::TYPE_SID);
    }
}
