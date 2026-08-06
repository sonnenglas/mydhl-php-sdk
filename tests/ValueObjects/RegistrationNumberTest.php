<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Tests\ValueObjects;

use PHPUnit\Framework\TestCase;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ValueObjects\RegistrationNumber;

class RegistrationNumberTest extends TestCase
{
    public function testEoriUsesTheThreeLetterWireCode(): void
    {
        $number = new RegistrationNumber(
            typeCode: RegistrationNumber::TYPE_EORI,
            number: 'DE123456789',
            issuerCountryCode: 'de',
        );

        self::assertSame(
            ['typeCode' => 'EOR', 'number' => 'DE123456789', 'issuerCountryCode' => 'DE'],
            $number->toArray(),
        );
    }

    public function testIossMapsToTheOverseasSupplierCode(): void
    {
        $number = new RegistrationNumber(
            typeCode: RegistrationNumber::TYPE_IOSS,
            number: 'IM4420001234',
            issuerCountryCode: 'IE',
        );

        self::assertSame('SDT', $number->toArray()['typeCode']);
    }

    /**
     * The spellings people reach for first are exactly the ones DHL rejects,
     * so they have to fail here rather than as a 422 from the API.
     */
    public function testRejectsSpelledOutCodesThatDhlDoesNotAccept(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("typeCode 'EORI' is not accepted");

        new RegistrationNumber(typeCode: 'EORI', number: 'DE123456789', issuerCountryCode: 'DE');
    }

    public function testRejectsUnknownTypeCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RegistrationNumber(typeCode: 'OSS', number: 'DE123456789', issuerCountryCode: 'DE');
    }

    public function testRejectsNonIsoIssuerCountry(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RegistrationNumber(
            typeCode: RegistrationNumber::TYPE_VAT,
            number: 'DE123456789',
            issuerCountryCode: 'DEU',
        );
    }
}
