# Upgrading from 2.x to 3.0

The 3.0 release realigns the SDK with the **DHL Express MyDHL API 3.3.1** specification
(released 2026-06-28) and closes the remaining gaps in endpoint coverage. 2.x was built
against 3.2.2 and had drifted from what DHL actually accepts in four places, each of which is
now caught locally instead of coming back as a 422.

Most upgrades need no code changes: everything below is either additive or, in the case of
error handling, a narrowing of what can be thrown. Read the two sections that follow this one
if you catch exceptions from the SDK or rely on `getLastRawResponse()`.

## New in 3.0: the rest of the API

Every operation in the 3.3.1 specification is now covered. The additions, all reachable from
`MyDHL`:

| Endpoint | Entry point |
|---|---|
| `POST /rates` (multi-piece) | `RateService::getRatesForMultiPieceShipment()` |
| `POST /landed-cost` | `LandedCostService::getLandedCost()` |
| `GET /products` | `ProductService::getProducts()` |
| `GET /address-validate` | `AddressService::validate()` / `isServiceable()` |
| `GET /identifiers` | `IdentifierService::allocate()` |
| `PATCH /shipments/{n}/add-piece` | `ShipmentService::addPieces()` |
| `PATCH /shipments/{n}/upload-image` | `ShipmentService::uploadImage()` |
| `PATCH /shipments/{n}/upload-invoice-data` | `ShipmentService::uploadInvoiceData()` |
| `POST /invoices/upload-invoice-data` | `InvoiceService::uploadInvoiceData()` |
| `GET /servicepoints` | `ServicePointService::search()` |
| `GET /reference-data` | `ReferenceDataService::get()` |
| `POST /early-shipment-screening` | `EarlyShipmentScreeningService::screen()` |

Several of these are enabled per account by DHL rather than being generally available; the
SDK surfaces their refusal as a `ClientException` carrying DHL's own error code.

`ExportDeclaration` and `Invoice` gained optional `incoterm`, `function` and
`customerReferences` arguments, appended after the existing ones. They are only serialized for
`upload-invoice-data`, which uses a different schema from `createShipment` — see
[the README](README.md#the-invoice-upload-declaration-is-not-the-shipment-declaration).
Existing `createShipment` payloads are byte-for-byte unchanged.

## Why

The `x-version` header DHL requires on every request was pinned to `3.2.0`. Alongside it, a
diff of the 3.3.1 schema against the payloads 2.x produced turned up three type-code and
required-field mismatches that the SDK happily sent and DHL rejected — or, worse, silently
accepted while dropping the field.

## Failed requests throw `ClientException` instead of a Guzzle exception

2.x let Guzzle's exceptions escape, so a rejected request surfaced as
`GuzzleHttp\Exception\ClientException` (4xx), `ServerException` (5xx) or `ConnectException`
(DNS, timeout, TLS) — three unrelated types, all leaking the HTTP client into calling code.
3.0 wraps every one of them in `Sonnenglas\MyDHL\Exceptions\ClientException`, which the
service methods already declared in `@throws`.

```php
// 2.x
try {
    $rates = $myDhl->getRateService()->getRates($request);
} catch (\GuzzleHttp\Exception\ClientException $e) {
    $status = $e->getResponse()->getStatusCode();
    // DHL's problem list was cut off by Guzzle's 120-character body summary
}

// 3.0
try {
    $rates = $myDhl->getRateService()->getRates($request);
} catch (\Sonnenglas\MyDHL\Exceptions\ClientException $e) {
    $status = $e->getStatusCode();   // null when DHL never answered
    $body = $e->getResponseBody();   // full body, `additionalDetails` included
    $guzzle = $e->getPrevious();     // the original exception, if you still need it
}
```

`getCode()` carries the HTTP status too (0 when there was no response), and a body that is not
valid JSON now throws `ClientException` rather than a bare `JsonException`. The exception
message is truncated at 2 000 characters; `getResponseBody()` is never truncated.

`ClientException`'s constructor keeps `Exception`'s `(string $message, int $code, ?Throwable
$previous)` signature and only appends an optional `?string $responseBody`, so code that
constructs it directly needs no change.

## Services are no longer created fresh on every getter call

`MyDHL::getRateService()` and friends now return the same instance for the lifetime of the
`MyDHL` object. In 2.x each call returned a new service, which quietly broke the raw-response
accessor:

```php
$myDhl->getRateService()->getRates($request);
$myDhl->getRateService()->getLastRawResponse(); // 2.x: [] — different instance. 3.0: the payload.
```

## `description` and `incoterm` are required on every shipment

`content.description` is `required` with `minLength: 1`, and `content.incoterm` is `required`
unconditionally — not only for customs-declarable shipments.

2.x defaulted `description` to `''` and always included it in the payload, and omitted
`incoterm` entirely on domestic shipments. Both now throw `MissingArgumentException` from the
`ShipmentRequest` constructor.

```php
// 2.x — accepted, produced content.description = "" and no content.incoterm
$request = new ShipmentRequest(
    // …
    pickup: Pickup::notRequested(),
);

// 3.0
$request = new ShipmentRequest(
    // …
    pickup: Pickup::notRequested(),
    description: 'Glass jars with embedded solar panel', // 1–70 characters
    incoterm: new Incoterm('DAP'),
);
```

The constructor signature is unchanged, so named arguments keep working — only the validation
is stricter.

## `RegistrationNumber` type codes are validated

DHL caps `registrationNumbers[].typeCode` at three characters and accepts a closed enum, so the
spelled-out identifiers 2.x shipped were never valid.

| 2.x constant | 2.x value | 3.0 value | Note |
|---|---|---|---|
| `TYPE_VAT` | `VAT` | `VAT` | unchanged |
| `TYPE_EORI` | `EORI` ❌ | `EOR` | "European Union Registration and Identification" |
| `TYPE_IOSS` | `IOSS` ❌ | `SDT` | IOSS is folded into the overseas-supplier code |
| `TYPE_OSS` | `OSS` ❌ | *removed* | DHL has no code for it |

`IMS` is the **UK Internal Market Scheme**, not IOSS — do not substitute it.

New constants: `TYPE_EIN`, `TYPE_FTZ`, `TYPE_MRN`. The full enum is exposed as
`RegistrationNumber::ALLOWED_TYPE_CODES`, and an unknown code now throws
`InvalidArgumentException`.

## `CustomerReference` type codes are validated

DHL uses a different enum at every position a reference can appear, and the shipment-level list
is much narrower than the package-level one. 2.x documented the wide list and enforced nothing.

| 2.x constant | 2.x value | 3.0 constant | 3.0 value |
|---|---|---|---|
| `TYPE_CONSIGNOR` | `CU` | `TYPE_CONSIGNOR` | `CU` |
| `TYPE_BUYER_ORDER` | `CO` ❌ | `TYPE_PURCHASE_ORDER` | `PON` |
| `TYPE_RECEIVER_REFERENCE` | `AAO` ❌ | `TYPE_ORDER_ID` | `OID` |
| `TYPE_CUSTOMS_DECLARATION` | `CDN` ❌ | `TYPE_MOVEMENT_REFERENCE` | `MRN` |

Also added: `TYPE_CONTRACT_NUMBER` (`CN`), `TYPE_CUSTOMER_IDENTIFIER` (`CID`), `TYPE_RMA`
(`RMA`). The full enum is `CustomerReference::ALLOWED_TYPE_CODES`.

## `trackBatch()` enforces DHL's batch limit

`GET /tracking` accepts at most 200 waybills (`maxItems: 200`). 2.x documented "hundreds" and
sent whatever it was given. 3.0 throws `InvalidArgumentException` past
`TrackingService::MAX_BATCH_SIZE`, so chunk longer lists:

```php
foreach (array_chunk($waybills, TrackingService::MAX_BATCH_SIZE) as $chunk) {
    $tracked = $myDhl->getTrackingService()->trackBatch($chunk);
}
```

## Tracking events now carry a timezone

`track()` sends `requestGMTOffsetPerEvent=true`. Without it DHL omits the offset, and
`TrackingEvent::getOccurredAt()` fell back to the local timezone of whatever machine ran the
code — which quietly shifted `TrackedShipment::getPickedUpAt()` by hours.

No API change, but `getOccurredAt()` results may move for code that had been compensating for
the missing offset. The batch endpoint has no equivalent option, so its events still carry no
offset — use `track()` when event times matter.
