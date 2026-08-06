<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL\Exceptions;

use Exception;
use Throwable;

class ClientException extends Exception
{
    /**
     * The first three parameters keep `Exception`'s signature, so code that
     * already constructs this exception positionally is unaffected.
     *
     * @param int $code HTTP status code DHL answered with, or 0 when the
     *                  request never produced a response (DNS, timeout, TLS).
     * @param ?string $responseBody Full response body — DHL puts the actual
     *                              problem list in `additionalDetails`, which
     *                              the truncated exception message cuts off.
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        private readonly ?string $responseBody = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * HTTP status code, or null when DHL never answered at all.
     */
    public function getStatusCode(): ?int
    {
        return $this->code !== 0 ? $this->code : null;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
