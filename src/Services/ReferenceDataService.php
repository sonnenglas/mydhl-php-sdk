<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Services;

use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Sonnenglas\MyDHL\Exceptions\InvalidArgumentException;
use Sonnenglas\MyDHL\ResponseParsers\ReferenceDataResponseParser;
use Sonnenglas\MyDHL\ValueObjects\ReferenceDataResult;
use Sonnenglas\MyDHL\ValueObjects\ReferenceDataSet;

/**
 * `GET /reference-data` — the code tables behind the other MyDHL endpoints:
 * country codes, product and service codes, incoterms, package types,
 * tracking event codes and so on.
 *
 * Rows are heterogeneous per dataset, so they stay generic maps rather than
 * being modelled one class per table — see `ReferenceDataSet`.
 */
class ReferenceDataService
{
    public const DATASET_COUNTRY = 'country';
    public const DATASET_COUNTRY_POSTALCODE_FORMAT = 'countryPostalcodeFormat';
    public const DATASET_DANGEROUS_GOODS = 'dangerousGoods';
    public const DATASET_INCOTERM = 'incoterm';
    public const DATASET_PRODUCT_CODE = 'productCode';
    public const DATASET_SERVICE_CODE = 'serviceCode';
    public const DATASET_PACKAGE_TYPE_CODE = 'packageTypeCode';
    public const DATASET_DOCUMENT_TYPE_CODE = 'documentTypeCode';
    public const DATASET_CUSTOMER_SHIPMENT_REFERENCE_TYPE = 'customerShipmentReferenceType';
    public const DATASET_CUSTOMER_PACKAGE_REFERENCE_TYPE = 'customerPackageReferenceType';
    public const DATASET_INVOICE_REFERENCE_TYPE = 'invoiceReferenceType';
    public const DATASET_INVOICE_ITEM_REFERENCE_TYPE = 'invoiceItemReferenceType';
    public const DATASET_REGISTRATION_NUMBER_TYPE_CODE = 'registrationNumberTypeCode';
    public const DATASET_COMMODITY_CATEGORY = 'commodityCategory';
    public const DATASET_RETURN_STATUS_MESSAGE = 'returnStatusMessage';
    public const DATASET_TRACKING_EVENT_CODE = 'trackingEventCode';
    public const DATASET_UNIT_OF_MEASUREMENT = 'unitOfMeasurement';
    public const DATASET_LANGUAGE_CODE = 'languageCode';
    public const DATASET_OUTPUT_IMAGE_TEMPLATE = 'outputImageTemplate';

    /** Every dataset in one call — a large response, so prefer a named dataset. */
    public const DATASET_ALL = 'all';

    public const OPERATOR_EQUAL = 'equal';
    public const OPERATOR_NOT_EQUAL = 'notEqual';
    public const OPERATOR_CONTAINS = 'contains';

    /** DHL applies at most three extra attribute/value/operator triples. */
    public const MAX_QUERY_STRING_FILTERS = 3;

    /** @var list<string> */
    public const ALLOWED_DATASETS = [
        self::DATASET_COUNTRY,
        self::DATASET_COUNTRY_POSTALCODE_FORMAT,
        self::DATASET_DANGEROUS_GOODS,
        self::DATASET_INCOTERM,
        self::DATASET_PRODUCT_CODE,
        self::DATASET_SERVICE_CODE,
        self::DATASET_PACKAGE_TYPE_CODE,
        self::DATASET_DOCUMENT_TYPE_CODE,
        self::DATASET_CUSTOMER_SHIPMENT_REFERENCE_TYPE,
        self::DATASET_CUSTOMER_PACKAGE_REFERENCE_TYPE,
        self::DATASET_INVOICE_REFERENCE_TYPE,
        self::DATASET_INVOICE_ITEM_REFERENCE_TYPE,
        self::DATASET_REGISTRATION_NUMBER_TYPE_CODE,
        self::DATASET_COMMODITY_CATEGORY,
        self::DATASET_RETURN_STATUS_MESSAGE,
        self::DATASET_TRACKING_EVENT_CODE,
        self::DATASET_UNIT_OF_MEASUREMENT,
        self::DATASET_LANGUAGE_CODE,
        self::DATASET_OUTPUT_IMAGE_TEMPLATE,
        self::DATASET_ALL,
    ];

    /** @var list<string> */
    private const ALLOWED_OPERATORS = [self::OPERATOR_EQUAL, self::OPERATOR_NOT_EQUAL, self::OPERATOR_CONTAINS];

    /** @var array<string, mixed> */
    private array $lastResponse = [];

    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Fetch one dataset, optionally narrowed down.
     *
     * Passing no filter returns the whole table — for `country` that is every
     * country DHL knows, so filter when you only need a row.
     *
     * @param list<string> $queryString Extra filters as '[attribute]:[value]:[comparisonOperator]'.
     * @throws ClientException
     */
    public function get(
        string $datasetName,
        string $filterByAttribute = '',
        string $filterByValue = '',
        string $comparisonOperator = self::OPERATOR_EQUAL,
        array $queryString = [],
    ): ReferenceDataResult {
        if (!in_array($datasetName, self::ALLOWED_DATASETS, true)) {
            throw new InvalidArgumentException(
                "Unknown datasetName '{$datasetName}'. Allowed: " . implode(', ', self::ALLOWED_DATASETS) . '.',
            );
        }

        if (!in_array($comparisonOperator, self::ALLOWED_OPERATORS, true)) {
            throw new InvalidArgumentException(
                'comparisonOperator must be one of ' . implode(', ', self::ALLOWED_OPERATORS)
                . ". Entered: {$comparisonOperator}",
            );
        }

        if (($filterByAttribute === '') !== ($filterByValue === '')) {
            throw new InvalidArgumentException(
                'filterByAttribute and filterByValue must be provided together (or both omitted).',
            );
        }

        if (count($queryString) > self::MAX_QUERY_STRING_FILTERS) {
            throw new InvalidArgumentException(
                'queryString accepts at most ' . self::MAX_QUERY_STRING_FILTERS . ' filters.',
            );
        }

        $query = ['datasetName' => $datasetName];

        if ($filterByAttribute !== '') {
            $query['filterByAttribute'] = $filterByAttribute;
            $query['filterByValue'] = $filterByValue;
            $query['comparisonOperator'] = $comparisonOperator;
        }

        if ($queryString !== []) {
            $query['queryString'] = implode(',', $queryString);
        }

        $this->lastResponse = $this->client->get('reference-data', $query);

        return (new ReferenceDataResponseParser($this->lastResponse))->parse();
    }

    /**
     * The requested dataset itself, skipping the result wrapper.
     *
     * @param list<string> $queryString
     * @throws ClientException
     */
    public function getDataset(
        string $datasetName,
        string $filterByAttribute = '',
        string $filterByValue = '',
        string $comparisonOperator = self::OPERATOR_EQUAL,
        array $queryString = [],
    ): ?ReferenceDataSet {
        $result = $this->get($datasetName, $filterByAttribute, $filterByValue, $comparisonOperator, $queryString);

        return $result->getDataset($datasetName) ?? $result->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function getLastRawResponse(): array
    {
        return $this->lastResponse;
    }
}
