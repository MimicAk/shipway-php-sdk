<?php

namespace MimicAk\ShipwayPhpSdk\Tests\Unit\Exceptions;

use GuzzleHttp\Psr7\Response;
use MimicAk\ShipwayPhpSdk\Exceptions\ApiException;
use MimicAk\ShipwayPhpSdk\Exceptions\AuthenticationException;
use MimicAk\ShipwayPhpSdk\Exceptions\ExceptionFactory;
use MimicAk\ShipwayPhpSdk\Exceptions\RateLimitException;
use MimicAk\ShipwayPhpSdk\Exceptions\ResourceException;
use MimicAk\ShipwayPhpSdk\Exceptions\ValidationException;
use MimicAk\ShipwayPhpSdk\Tests\TestCase;

class ExceptionTest extends TestCase
{
    private function makeResponse(int $status, array $body = [], array $headers = []): Response
    {
        return new Response($status, array_merge(['Content-Type' => 'application/json'], $headers), json_encode($body));
    }

    public function testFactory401ReturnsAuthenticationException(): void
    {
        $response  = $this->makeResponse(401, ['message' => 'Unauthorized']);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
        $this->assertSame(401, $exception->getStatusCode());
        $this->assertTrue($exception->isUnauthorized());
        $this->assertFalse($exception->isForbidden());
    }

    public function testFactory403ReturnsForbiddenAuthException(): void
    {
        $response  = $this->makeResponse(403, ['message' => 'Forbidden']);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
        $this->assertTrue($exception->isForbidden());
    }

    public function testFactory404ReturnsResourceException(): void
    {
        $response  = $this->makeResponse(404, ['message' => 'Not found']);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(ResourceException::class, $exception);
        $this->assertSame(404, $exception->getStatusCode());
    }

    public function testFactory422ReturnsValidationException(): void
    {
        $response  = $this->makeResponse(422, ['message' => 'Validation failed', 'errors' => ['order_id' => 'Required']]);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function testFactory429ReturnsRateLimitException(): void
    {
        $response  = $this->makeResponse(429, ['message' => 'Too many requests'], ['retry-after' => '60']);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(RateLimitException::class, $exception);
    }

    public function testFactory500ReturnsApiException(): void
    {
        $response  = $this->makeResponse(500, ['message' => 'Server error']);
        $exception = ExceptionFactory::createFromResponse($response);

        $this->assertInstanceOf(ApiException::class, $exception);
        $this->assertTrue($exception->isServerError());
    }

    public function testValidationExceptionGetErrors(): void
    {
        $e = new ValidationException('Validation failed', 422, ['field1' => 'Required', 'field2' => 'Too short']);

        $this->assertTrue($e->hasErrorForField('field1'));
        $this->assertFalse($e->hasErrorForField('nonexistent'));
        $this->assertSame('Required', $e->getFirstErrorForField('field1'));
        $this->assertNotEmpty($e->getErrorSummary());
    }

    public function testAuthenticationExceptionSuggestedAction(): void
    {
        $e401 = new AuthenticationException('Unauthorized', 401);
        $e403 = new AuthenticationException('Forbidden', 403);

        $this->assertStringContainsString('credentials', $e401->getSuggestedAction());
        $this->assertStringContainsString('permission', $e403->getSuggestedAction());
    }

    public function testApiExceptionClientServerCheck(): void
    {
        $client = new ApiException('Bad request', 400);
        $server = new ApiException('Server error', 500);

        $this->assertTrue($client->isClientError());
        $this->assertFalse($client->isServerError());
        $this->assertFalse($server->isClientError());
        $this->assertTrue($server->isServerError());
    }

    public function testApiExceptionToArray(): void
    {
        $e     = new ApiException('Test', 400, null, [], 'ERR_CODE', null, '/api/test', 'POST');
        $array = $e->toArray();

        $this->assertSame(400, $array['status_code']);
        $this->assertSame('/api/test', $array['api_endpoint']);
        $this->assertSame('POST', $array['http_method']);
    }
}
