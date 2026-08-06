<?php

declare(strict_types=1);

namespace Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Sonnenglas\MyDHL\Client;
use Sonnenglas\MyDHL\Exceptions\ClientException;
use Throwable;

final class ClientTest extends TestCase
{
    public function testTestMode(): void
    {
        $client = new Client('user', 'pass', testMode: true);

        self::assertStringContainsString('test', $client->getBaseUri());
    }

    public function testDecodesJsonResponse(): void
    {
        $client = $this->clientWithResponses([new Response(200, [], '{"products":[]}')]);

        self::assertSame(['products' => []], $client->get('rates', ['foo' => 'bar']));
    }

    public function testEmptyBodyDecodesToEmptyArray(): void
    {
        $client = $this->clientWithResponses([new Response(204, [], '')]);

        self::assertSame([], $client->patch('shipments/123/upload-image', ['foo' => 'bar']));
    }

    public function testRelativeUriIsResolvedAgainstTheBaseUri(): void
    {
        $requests = [];
        $client = $this->clientWithResponses([new Response(200, [], '{}')], $requests);

        $client->patch('shipments/1234567890/add-piece', ['foo' => 'bar']);

        self::assertCount(1, $requests);
        self::assertSame(
            'https://express.api.dhl.com/mydhlapi/test/shipments/1234567890/add-piece',
            (string) $requests[0]->getUri(),
        );
    }

    public function testRequiredHeadersAreSent(): void
    {
        $requests = [];
        $client = $this->clientWithResponses([new Response(200, [], '{}')], $requests);

        $client->get('rates', []);

        $request = $requests[0];
        self::assertSame(Client::API_VERSION, $request->getHeaderLine('x-version'));
        // DHL caps Message-Reference at 36 characters; a UUID string is exactly that.
        self::assertSame(36, strlen($request->getHeaderLine('Message-Reference')));
        self::assertMatchesRegularExpression(
            '/^[A-Za-z]{3}, \d{2} [A-Za-z]{3} \d{4} \d{2}:\d{2}:\d{2} GMT$/',
            $request->getHeaderLine('Message-Reference-Date'),
        );
    }

    public function testErrorResponseIsWrappedInClientException(): void
    {
        $body = '{"detail":"Invalid postal code","additionalDetails":["postalCode is invalid"]}';
        $client = $this->clientWithResponses([new Response(422, [], $body)]);

        try {
            $client->get('rates', []);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertSame(422, $e->getStatusCode());
            self::assertSame(422, $e->getCode());
            self::assertSame($body, $e->getResponseBody());
            self::assertStringContainsString('GET rates failed with HTTP 422', $e->getMessage());
            self::assertStringContainsString('additionalDetails', $e->getMessage());
            self::assertNotNull($e->getPrevious());
        }
    }

    public function testErrorBodyIsReadableEvenAfterGuzzleSummarizedIt(): void
    {
        // Guzzle reads the body itself to build the exception summary; the
        // wrapping must still see the whole thing.
        $client = $this->clientWithResponses([new Response(400, [], str_repeat('x', 500))]);

        try {
            $client->get('rates', []);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertSame(str_repeat('x', 500), $e->getResponseBody());
        }
    }

    public function testLargeErrorBodyIsTruncatedInMessageButKeptInFull(): void
    {
        $body = str_repeat('y', 5000);
        $client = $this->clientWithResponses([new Response(500, [], $body)]);

        try {
            $client->get('rates', []);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertSame($body, $e->getResponseBody());
            self::assertStringContainsString('truncated', $e->getMessage());
            self::assertLessThan(strlen($body), strlen($e->getMessage()));
        }
    }

    public function testConnectionFailureIsWrappedWithoutAStatusCode(): void
    {
        $client = $this->clientWithResponses([
            new ConnectException('Could not resolve host', new Request('GET', 'rates')),
        ]);

        try {
            $client->get('rates', []);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertNull($e->getStatusCode());
            self::assertSame(0, $e->getCode());
            self::assertNull($e->getResponseBody());
            self::assertStringContainsString('Could not resolve host', $e->getMessage());
            self::assertInstanceOf(ConnectException::class, $e->getPrevious());
        }
    }

    public function testMalformedJsonIsWrappedInClientException(): void
    {
        $client = $this->clientWithResponses([new Response(200, [], '<html>gateway</html>')]);

        try {
            $client->get('rates', []);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertSame('<html>gateway</html>', $e->getResponseBody());
            self::assertStringContainsString('not valid JSON', $e->getMessage());
        }
    }

    public function testExceptionMessageDoesNotLeakCredentials(): void
    {
        $client = $this->clientWithResponses([new Response(401, [], '{"detail":"Unauthorized"}')]);

        try {
            $client->get('rates', ['accountNumber' => '123456789']);
            self::fail('Expected a ClientException.');
        } catch (ClientException $e) {
            self::assertStringNotContainsString('s3cr3t', $e->getMessage());
            self::assertStringNotContainsString('apiuser', $e->getMessage());
        }
    }

    /**
     * @param list<Response|Throwable> $responses
     * @param list<RequestInterface> $recordedRequests
     */
    private function clientWithResponses(array $responses, array &$recordedRequests = []): Client
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::mapRequest(
            static function (RequestInterface $request) use (&$recordedRequests): RequestInterface {
                $recordedRequests[] = $request;

                return $request;
            },
        ));

        return new Client('apiuser', 's3cr3t', testMode: true, httpClient: new GuzzleClient(['handler' => $stack]));
    }
}
