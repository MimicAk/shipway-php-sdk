<?php

namespace MimicAk\ShipwayPhpSdk\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use MimicAk\ShipwayPhpSdk\Config\API;
use MimicAk\ShipwayPhpSdk\Exceptions\ExceptionFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use MimicAk\ShipwayPhpSdk\Config\Configuration;
use MimicAk\ShipwayPhpSdk\Exceptions\ApiException;

class HttpClient
{
    private Client $client;
    private Configuration $config;
    private LoggerInterface $logger;

    public function __construct(Configuration $config, ?LoggerInterface $logger = null)
    {
        $this->config = $config;
        $this->logger = $logger ?? new NullLogger();

        $clientConfig = [
            'base_uri' => $config->getBaseUrl(),
            'timeout'  => $config->getTimeout(),
            'headers'  => $this->getDefaultHeaders(),
            'verify'   => false,
        ];

        if ($config->getDebug()) {
            $clientConfig['debug'] = true;
        }

        $this->client = new Client($clientConfig);
    }

    public function getConfig(): Configuration
    {
        return $this->config;
    }

    private function getDefaultHeaders(): array
    {
        $headers = [
            'Authorization' => 'Basic ' . $this->config->getToken(),
            'Content-Type'  => 'application/json',
            'Accept'        => 'application/json',
            'User-Agent'    => API::USER_AGENT,
        ];

        if ($this->config->getPartnerCode()) {
            $headers['X-Partner-Code'] = $this->config->getPartnerCode();
        }

        return $headers;
    }

    public function request(string $method, string $uri, array $options = []): ResponseInterface
    {
        $attempts = 0;
        $maxAttempts = $this->config->getRetryAttempts();

        while ($attempts <= $maxAttempts) {
            try {
                $this->logger->debug('Shipway API Request', [
                    'method'  => $method,
                    'uri'     => $uri,
                    'attempt' => $attempts + 1,
                ]);

                $response = $this->client->request($method, $uri, $options);

                $this->logger->debug('Shipway API Response', [
                    'status' => $response->getStatusCode(),
                ]);

                return $this->handleResponse($response);
            } catch (RequestException $e) {
                $attempts++;

                if ($attempts > $maxAttempts || !$this->isRetryable($e->getResponse())) {
                    $this->logger->error('Shipway API Request Failed', [
                        'method'  => $method,
                        'uri'     => $uri,
                        'attempt' => $attempts,
                        'error'   => $e->getMessage(),
                    ]);
                    throw $this->handleException($e, $method, $uri, $options['json'] ?? null);
                }

                $this->logger->warning('Shipway API Request Retrying', [
                    'method'       => $method,
                    'uri'          => $uri,
                    'attempt'      => $attempts,
                    'next_attempt' => $attempts + 1,
                ]);

                usleep((int) (1000000 * pow(2, $attempts - 1)));
            }
        }

        throw new ApiException('Maximum retry attempts exceeded');
    }

    private function handleResponse(ResponseInterface $response): ResponseInterface
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode >= 200 && $statusCode < 300) {
            return $response;
        }

        throw ExceptionFactory::createFromResponse($response);
    }

    private function isRetryable(?ResponseInterface $response): bool
    {
        if (!$response) {
            return true;
        }

        return in_array($response->getStatusCode(), [429, 500, 502, 503, 504]);
    }

    private function handleException(RequestException $e, string $method, string $uri, ?array $data): ApiException
    {
        if ($e->hasResponse()) {
            return ExceptionFactory::createFromResponse($e->getResponse(), $uri, $method, $data);
        }

        return new ApiException($e->getMessage(), 0, $e);
    }

    public function getClient(): Client
    {
        return $this->client;
    }
}
