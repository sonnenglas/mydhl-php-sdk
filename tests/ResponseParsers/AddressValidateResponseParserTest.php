<?php

declare(strict_types=1);

namespace Tests\ResponseParsers;

use Sonnenglas\MyDHL\ResponseParsers\AddressValidateResponseParser;
use Tests\TestCase;

final class AddressValidateResponseParserTest extends TestCase
{
    public function testParsesServiceableAddressesIncludingTheServiceArea(): void
    {
        $addresses = (new AddressValidateResponseParser(
            self::loadJsonFixture('fixtures/address_validate.json'),
        ))->parse();

        self::assertCount(2, $addresses);
        self::assertSame('DE', $addresses[0]->countryCode);
        self::assertSame('10117', $addresses[0]->postalCode);
        self::assertSame('BERLIN', $addresses[0]->cityName);
        self::assertSame('BER', $addresses[0]->serviceAreaCode);
        self::assertSame('BERLIN-GERMANY', $addresses[0]->serviceAreaDescription);
        self::assertSame('+02:00', $addresses[0]->gmtOffset);
    }

    /**
     * Only countryCode and postalCode are required by the schema; everything
     * else may be missing on a partial match.
     */
    public function testTolerantOfAddressesWithoutAServiceArea(): void
    {
        $addresses = (new AddressValidateResponseParser(
            self::loadJsonFixture('fixtures/address_validate.json'),
        ))->parse();

        self::assertSame('10119', $addresses[1]->postalCode);
        self::assertNull($addresses[1]->cityName);
        self::assertNull($addresses[1]->countyName);
        self::assertNull($addresses[1]->serviceAreaCode);
    }

    public function testParsesWarnings(): void
    {
        $parser = new AddressValidateResponseParser(self::loadJsonFixture('fixtures/address_validate.json'));

        self::assertSame(
            ['The postal code was corrected to the nearest serviceable area.'],
            $parser->parseWarnings(),
        );
        self::assertSame([], (new AddressValidateResponseParser([]))->parseWarnings());
    }

    public function testReturnsNoAddressesForAnEmptyOrMalformedPayload(): void
    {
        self::assertSame([], (new AddressValidateResponseParser([]))->parse());
        self::assertSame([], (new AddressValidateResponseParser(['address' => 'nope']))->parse());
        self::assertSame([], (new AddressValidateResponseParser(['address' => ['nope']]))->parse());
    }
}
