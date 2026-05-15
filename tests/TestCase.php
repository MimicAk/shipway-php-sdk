<?php

namespace MimicAk\ShipwayPhpSdk\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use MimicAk\ShipwayPhpSdk\Client\HttpClient;
use MimicAk\ShipwayPhpSdk\Config\Configuration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase
{
    protected function makeHttpClient(array $responses = []): HttpClient
    {
        $config = new Configuration('test@example.com', 'test-api-key');

        $mock    = new MockHandler($responses);
        $handler = HandlerStack::create($mock);
        $guzzle  = new Client(['handler' => $handler]);

        $httpClient = new HttpClient($config);

        $ref = new \ReflectionProperty(HttpClient::class, 'client');
        $ref->setAccessible(true);
        $ref->setValue($httpClient, $guzzle);

        return $httpClient;
    }

    protected function jsonResponse(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }
}
