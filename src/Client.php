<?php

declare(strict_types=1);

namespace Sonnenglas\MyDHL;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use Ramsey\Uuid\Uuid;
use Sonnenglas\MyDHL\Exceptions\ClientException;

class Client
{
    /**
     * Interface version sent in the `x-version` header. DHL declares this
     * parameter required with the spec version as its default, so it has to
     * track the spec the payloads are built against.
     */
    public const API_VERSION = '3.3.1';

    protected const URI_PRODUCTION = 'https://express.api.dhl.com/mydhlapi/';
    protected const URI_TEST = 'https://express.api.dhl.com/mydhlapi/test/';

    /**
     * DHL error bodies are usually small, but a rejected multi-piece shipment
     * can come back with a problem per package. Past this size the body is
     * only exposed through `ClientException::getResponseBody()`, so that an
     * exception message stays loggable.
     */
    private const MAX_BODY_LENGTH_IN_MESSAGE = 2000;

    protected string $baseUri;

    protected string $lastMessageReference;

    protected GuzzleClient $httpClient;

    public function __construct(
        protected string $username,
        protected string $password,
        protected bool $testMode,
        ?GuzzleClient $httpClient = null,
    ) {
        $this->baseUri = $this->testMode ? self::URI_TEST : self::URI_PRODUCTION;
        $this->httpClient = $httpClient ?? new GuzzleClient();
    }

    public function getBaseUri(): string
    {
        return $this->baseUri;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ClientException
     */
    public function get(string $uri, array $query): array
    {
        return $this->request('GET', $uri, $query);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ClientException
     */
    public function post(string $uri, array $query): array
    {
        return $this->request('POST', $uri, $query);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ClientException
     */
    public function delete(string $uri, array $query = []): array
    {
        return $this->request('DELETE', $uri, $query);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ClientException
     */
    public function patch(string $uri, array $query): array
    {
        return $this->request('PATCH', $uri, $query);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     * @throws ClientException
     */
    private function request(string $method, string $uri, array $query): array
    {
        $options = $this->getRequestOptions($method, $query);

        try {
            $response = $this->httpClient->request($method, $uri, $options);
        } catch (BadResponseException $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            $responseBody = $this->readBody($e->getResponse());

            throw new ClientException(
                sprintf(
                    '%s %s failed with HTTP %d: %s',
                    $method,
                    $uri,
                    $statusCode,
                    $this->summarizeBody($responseBody),
                ),
                $statusCode,
                $e,
                $responseBody,
            );
        } catch (GuzzleException $e) {
            // No response at all: DNS failure, connect/read timeout, TLS error.
            throw new ClientException(
                sprintf('%s %s failed: %s', $method, $uri, $e->getMessage()),
                0,
                $e,
            );
        }

        $body = $this->readBody($response);
        if ($body === '') {
            return [];
        }

        try {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new ClientException(
                sprintf('%s %s returned a body that is not valid JSON: %s', $method, $uri, $e->getMessage()),
                $response->getStatusCode(),
                $e,
                $body,
            );
        }

        return $decoded;
    }

    /**
     * Reads a response body in full, rewinding first: middleware (Guzzle's own
     * error-summary generation among it) may have consumed the stream already.
     */
    private function readBody(ResponseInterface $response): string
    {
        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        return $body->getContents();
    }

    private function summarizeBody(string $body): string
    {
        if (strlen($body) <= self::MAX_BODY_LENGTH_IN_MESSAGE) {
            return $body;
        }

        return substr($body, 0, self::MAX_BODY_LENGTH_IN_MESSAGE)
            . '… (truncated, full body available via ClientException::getResponseBody())';
    }

    protected function generateMessageReference(): string
    {
        $this->lastMessageReference = Uuid::uuid6()->toString();

        return $this->lastMessageReference;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    protected function getRequestOptions(string $method, array $query): array
    {
        $requestOptions = [
            'base_uri' => $this->baseUri,
            'auth' => [$this->username, $this->password],
            'headers' => [
                'Content-Type' => 'application/json',
                'Message-Reference' => $this->generateMessageReference(),
                'Message-Reference-Date' => gmdate('D, d M Y H:i:s \G\M\T'),
                'x-version' => self::API_VERSION,
            ],
        ];

        if ($method === 'GET' || $method === 'DELETE') {
            $requestOptions['query'] = $query;
        } elseif ($query !== []) {
            $requestOptions['json'] = $query;
        }

        return $requestOptions;
    }
}
