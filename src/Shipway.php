<?php

namespace MimicAk\ShipwayPhpSdk;

use MimicAk\ShipwayPhpSdk\Client\HttpClient;
use MimicAk\ShipwayPhpSdk\Config\Configuration;
use MimicAk\ShipwayPhpSdk\Resources\Courier;
use MimicAk\ShipwayPhpSdk\Resources\Orders;
use MimicAk\ShipwayPhpSdk\Resources\Warehouse;

class Shipway
{
    private HttpClient $httpClient;
    private array $resources = [];

    /**
     * @param string $userEmail Your Shipway-registered email address
     * @param string $apiKey    Your Shipway license key (Profile > Manage Profile)
     * @param array  $config    Optional overrides: base_url, timeout, retry_attempts, debug, partner_code, webhook_secret
     */
    public function __construct(string $userEmail, string $apiKey, array $config = [])
    {
        $configuration = Configuration::fromArray(array_merge($config, [
            'user_email' => $userEmail,
            'api_key'    => $apiKey,
        ]));
        $this->httpClient = new HttpClient($configuration);
    }

    public static function create(string $userEmail, string $apiKey, array $config = []): self
    {
        return new self($userEmail, $apiKey, $config);
    }

    /**
     * Create client from SHIPWAY_USER_EMAIL and SHIPWAY_API_KEY environment variables.
     */
    public static function createFromEnv(array $config = []): self
    {
        $configuration = Configuration::fromEnv();
        return new self(
            $configuration->getUserEmail(),
            $configuration->getApiKey(),
            $config
        );
    }

    public function orders(): Orders
    {
        return $this->resources['orders'] ??= new Orders($this->httpClient);
    }

    public function courier(): Courier
    {
        return $this->resources['courier'] ??= new Courier($this->httpClient);
    }

    public function warehouse(): Warehouse
    {
        return $this->resources['warehouse'] ??= new Warehouse($this->httpClient);
    }

    public function getHttpClient(): HttpClient
    {
        return $this->httpClient;
    }

    public function getConfig(): Configuration
    {
        return $this->httpClient->getConfig();
    }
}
